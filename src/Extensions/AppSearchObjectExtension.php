<?php

namespace Pikselin\AppSearch\Extensions;

use Pikselin\AppSearch\Services\AppSearchIndexer;
use Psr\Log\LoggerInterface;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Environment;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\ReadonlyField;
use SilverStripe\ORM\DataExtension;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\DB;

/**
 * Class AppSearchObjectExtension
 * @package MPI\Pikselin\Extensions
 *
 * This can be extended by any DataObject to enable AppSearch indexing.
 * - adds/updates the index on publish
 * - removes from index on delete
 *
 * The DataObject should/can have these variables
 *   $appsearch_index_fields - an array of DataObject field names to be added to the index.
 * These are just the extra fields specified in the object. All standard fields will be added automatically.
 *
 * example:
private static $appsearch_index_fields = [
    'Name',
    'Description',
    'LegislationTypes'
];
 *
 */
class AppSearchObjectExtension extends DataExtension
{
    use Configurable;

    /**
     * @config
     *
     * @var boolean
     */
    private static $enable_indexer = true;

    /**
     * @config
     * If true, relationship is indexed just as an array of object Titles (which might be better for faceting/filtering).
     * Otherwise, relationship is indexed as an array map of ID and Titles.
     *
     * @var bool
     */
    private static $index_relationship_titles_only = true;

    private static $db = [
        'AppSearchIndexed' => 'Datetime',
        'AppSearchError' => 'Varchar(200)',
        'AppSearchID' => 'Varchar(200)'
    ];

    /**
     * @param FieldList
     */
    public function updateCMSFields(FieldList $fields)
    {
        $fields->removeByName('AppSearchIndexed');
        $fields->removeByName('AppSearchID');
        $fields->removeByName('AppSearchError');
    }

    /**
     * @param FieldList
     */
    public function updateSettingsFields(FieldList $fields)
    {
        if ($this->owner->indexEnabled()) {
            $fields->addFieldsToTab(
                'Root.Search',
                [
                    ReadonlyField::create('AppSearchIndexed', 'Last indexed in AppSearch')
                        ->setDescription($this->owner->AppSearchError),
                    ReadonlyField::create('AppSearchID','AppSearch ID')
                ]
            );
        }
    }

    /**
     * @return bool
     */
    public function indexEnabled(): bool
    {
        return $this->config()->get('enable_indexer') ? true : false;
    }

    /**
     * Index to AppSearch after a publish (not just a draft).
     * Triggered from the Versioned::publishSingle().
     */
    public function onAfterPublish()
    {
        if ($this->owner->indexEnabled()) {
            if (in_array(false, $this->owner->invokeWithExtensions('canIndexInAppSearch'))) {
                $this->owner->removeFromAppSearch();
            } else {
                // check to see if the classname changed, if it has then it might
                // need to be removed from other indexes before being re-added
                if ($this->owner->isChanged('ClassName')) {
                    $this->owner->removeFromAppSearch();
                }

                $this->owner->indexInAppSearch();
            }
        }
    }

    /**
     * Index this record into AppSearch if configured to do so
     *
     * @return bool
     */
    public function indexInAppSearch(): bool
    {
        if (in_array(false, $this->owner->invokeWithExtensions('canIndexInAppSearch'))) {
            return false;
        }

        $indexer = Injector::inst()->get(AppSearchIndexer::class);

        try {
            if ($indexer->indexItem($this->owner)) {
                $appSearchID = $indexer->generateAppSearchIndexID($this->owner);
                $this->touchAppSearchIndexedDate(false, $appSearchID);

                return true;
            }
        } catch (Throwable $e) {
            Injector::inst()->create(LoggerInterface::class)->error($e);

            $schema = DataObject::getSchema();
            $table = $schema->tableForField($this->owner->ClassName, 'AppSearchError');

            DB::query(
                sprintf(
                    'UPDATE %s SET AppSearchError = \'%s\' WHERE ID = %s',
                    $table,
                    Convert::raw2sql($e->getMessage()),
                    $this->owner->ID
                )
            );

            $this->owner->AppSearchError = $e->getMessage();
        }

        return false;
    }

    /**
     * Remove from AppSearch index on delete.
     */
    public function onBeforeDelete()
    {
        if ($this->owner->indexEnabled()) {
            $this->removeFromAppSearch();
        }
    }

    /**
     * Remove from index on unpublish.
     * Triggered from the Versioned::doUnpublish().
     */
    public function onAfterUnpublish()
    {
        if ($this->owner->indexEnabled()) {
            $this->removeFromAppSearch();
        }
    }

    /**
     * Remove from index on archive.
     * Triggered from the Versioned::doArchive().
     */
    public function onAfterArchive()
    {
        if ($this->owner->indexEnabled()) {
            $this->removeFromAppSearch();
        }
    }

    /**
     * Remove AppSearch field values before duplicating object.
     */
    public function onBeforeDuplicate()
    {
        $this->owner->AppSearchID = null;
        $this->owner->AppSearchIndexed = null;
        $this->owner->AppSearchError = null;
    }

    /**
     * Remove from AppSearch index.
     *
     * @return boolean
     */
    public function removeFromAppSearch(): bool
    {
        if (!$this->owner->AppSearchID) {
            // Not in the index, so skipping
            return false;
        }

        $indexer = Injector::inst()->get(AppSearchIndexer::class);

        try {
            $indexer->deleteItem($this->owner->AppSearchID);
            $this->markAsRemovedFromAppSearchIndex();
        } catch (Throwable $e) {
            Injector::inst()->create(LoggerInterface::class)->error($e);
            return false;
        }

        return true;
    }

    /**
     * Search records in AppSearch.
     *
     * @param string $query
     * @param array|null $searchParams
     * @return array|null
     */
    public static function searchIndex(string $query = '', array $searchParams = null)
    {
        $searchResponse = null;

        $engineName = Environment::getEnv('SWIFTTYPE_ENGINE_NAME');
        $client = static::getAppSearchClient();

        if ($client && $engineName) {
            $searchResponse = $client->search($engineName, $query, $searchParams);
        }

        return $searchResponse;
    }

    /**
     *
     */
    public function markAsRemovedFromAppSearchIndex()
    {
        $this->touchAppSearchIndexedDate(true);
    }

    /**
     * Update the AppSearchIndexed date for this object.
     */
    public function touchAppSearchIndexedDate($isDeleted = false, $appSearchID = null)
    {
        $newValue = $isDeleted ? 'null' : 'NOW()';
        $this->updateAppSearchFields([
            'AppSearchIndexed' => $newValue,
        ]);

        if ($appSearchID) {
            $this->updateAppSearchFields([
                'AppSearchID' => "'" . $appSearchID . "'",
            ]);
        }
    }

    /**
     * Update search metadata without triggering draft state etc
     */
    private function updateAppSearchFields($fields)
    {
        $schema = DataObject::getSchema();
        $table = $schema->tableForField($this->owner->ClassName, 'AppSearchIndexed');

        if ($table && count($fields)) {
            $sets = [];
            foreach ($fields as $field => $value) {
                $sets[] = "$field = $value";
            }
            $set = implode(', ', $sets);
            DB::query(sprintf('UPDATE %s SET %s WHERE ID = %s', $table, $set, $this->owner->ID));

            if ($this->owner->hasExtension('SilverStripe\Versioned\Versioned')) {
                DB::query(
                    sprintf(
                        'UPDATE %s_Live SET %s WHERE ID = %s',
                        $table,
                        $set,
                        $this->owner->ID
                    )
                );
            }
        }
    }
}
