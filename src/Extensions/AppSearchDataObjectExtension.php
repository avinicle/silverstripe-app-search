<?php

namespace Pikselin\AppSearch\Extensions;

use Pikselin\AppSearch\Services\IndexFileConfiguration;
use Pikselin\AppSearch\Services\Traits\FileConfigurationAware;
use SilverStripe\Core\Extensible;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\ReadonlyField;
use SilverStripe\ORM\DataExtension;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\DB;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\SearchService\Service\IndexConfiguration;
use SilverStripe\SearchService\Service\Traits\ConfigurationAware;
use SilverStripe\Versioned\Versioned;

/**
 * Add/re-arrange search-related fields for DataObject admin forms.
 */
class AppSearchDataObjectExtension extends DataExtension
{
    use Extensible;
    use ConfigurationAware;

    /**
     * @var array
     */
    private static $dependencies = [
        'configuration' => '%$' . IndexConfiguration::class,
    ];

    private static $db = [
        'AppSearchID' => 'Varchar',
    ];

    /**
     * Remove AppSearch fields from main tab as they will have their own tab in Settings.
     *
     * @param FieldList
     */
    public function updateCMSFields(FieldList $fields)
    {
        $fields->removeByName('SearchIndexed');
        $fields->removeByName('AppSearchID');
    }

    /**
     * AppSearch fields have their own tab in Settings.
     *
     * @param FieldList
     */
    public function updateSettingsFields(FieldList $fields)
    {
        if ($this->getConfiguration()->isEnabled()) {
            $fields->addFieldsToTab(
                'Root.Search',
                [
                    ReadonlyField::create('SearchIndexed', 'Last indexed in AppSearch'),
                    ReadonlyField::create('AppSearchID', 'AppSearch ID'),
                ]
            );
        }
    }

    public function updateSearchAttributes(&$attributes)
    {
        $schema = DataObject::getSchema();
        $table = $schema->tableForField($this->owner->getDataObject()->ClassName, 'AppSearchID');
        $dataObject = $this->owner->getDataObject();

        // TODO: how to leave value empty is object is removed from index???

        if ($table) {
            $newIdentifier = $attributes['id'];
            DB::query(sprintf(
                "UPDATE %s "
                . "SET AppSearchID = %s "
                . "WHERE ID = %s",
                $table,
                $newIdentifier,
                $dataObject->ID
            ));

            if ($dataObject->hasExtension(Versioned::class) && $dataObject->hasStages()) {
                DB::query(sprintf(
                    "UPDATE %s_Live "
                    . "SET AppSearchID = %s "
                    . "WHERE ID = %s",
                    $table,
                    $newIdentifier,
                    $dataObject->ID
                ));
            }
        }
    }
}
