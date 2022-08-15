<?php

namespace Pikselin\AppSearch\Services;

use Elastic\EnterpriseSearch\AppSearch\Request;
use Elastic\EnterpriseSearch\AppSearch\Schema;
use LogicException;
use Pikselin\AppSearch\Extensions\AppSearchObjectExtension;
use Psr\Log\LoggerInterface;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\ORM\ArrayList;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBBoolean;
use SilverStripe\ORM\FieldType\DBDate;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\ORM\FieldType\DBForeignKey;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\ORM\Map;
use SilverStripe\ORM\RelationList;

class AppSearchIndexer
{
    use Configurable;

    /**
     * Include rendered markup from the object's `Link` method in the index.
     *
     * @config
     */
    private static $include_page_content = true;

    /**
     * @config
     */
    private static $attributes_blacklisted = [
        'ID', 'Title', 'ClassName', 'LastEdited', 'Created'
    ];

    /**
     * Get AppSearch service via AppSearch
     *
     * @return AppSearchService
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    public static function getService()
    {
        return Injector::inst()->get(AppSearchService::class);
    }

    /**
     * Adds the object to the AppSearch index.
     * Return false if the item wasn't indexed for some reason.
     *
     * @param $item     SS DataObject
     * @return \Elastic\EnterpriseSearch\Response\Response|false
     */
    public function indexItem($item)
    {
        $engine = $this->getService()->getEngine();
        $appSearch = $this->getService()->getAppSearch();

        $result = false;

        if ($appSearch &&  $engine && $this->shouldBeIndexed($item)) {
            $doc = $this->parseObjectForIndexing($item);
            $result = $appSearch->indexDocuments(
                new Request\IndexDocuments(
                    $engine,
                    [$doc]
                )
            );
//            print_r($result->asArray());
//            echo "<pre>";
//            var_dump($result->getResponse());
//            echo "</pre>";
//            die('moo');
//
            // if status code is not ok
            if ($result->getResponse()->getStatusCode() != 200) {
//            if (isset($result['errors']) && count($result['errors']) > 0) {
                $this->logIndexError($result->getResponse()->getReasonPhrase(), $item);
            } else {
                $this->logAsIndexed($item);
            }
        }

        return $result;
    }

    /**
     * Parse the SS object into an array to be indexed into AppSearch.
     *  - Standard attributes are always added
     *  - field specified per object type. Example:
     * private static $appsearch_index_fields = [
     *  'Name',
     *  'Description',
     *  'MyCustomField'
     * ];
     *
     * @param DataObject $item         SS DataObject to be indexed
     * @return array
     */
    public function parseObjectForIndexing($item)
    {
        $id = $this->generateAppSearchIndexID($item);
        $doc = new Schema\Document($id);

        // Standard object attributes to be added to the index
        // SS ID
        $doc->object_id = $item->ID;
        // SS classname (short)
        $doc->class = $this->parsedClassName($item);
        $doc->environment = $this->getService()->getEnvironment();
        $doc->link = str_replace(['?stage=Stage', '?stage=Live'], '', $item->AbsoluteLink());
        $doc->last_edited = $item->dbObject('LastEdited')->Rfc3339();
        $doc->created = $item->dbObject('Created')->Rfc3339();
        $doc->indexed_timestamp = date('c');

        // elemental data or data from the main content div, which is configurable
        if ($this->config()->get('include_page_content')) {
            $doc->body = Injector::inst()->create(AppSearchPageCrawler::class, $item)->getMainContent();
        }

        // Index the extra attributes specified in each object type
        if (isset($item->config()->appsearch_index_fields)) {
            $additionalFields = $item->config()->appsearch_index_fields;

            foreach ($additionalFields as $attributeName) {
                // fetch the db object, or fallback to the getters but prefer
                // the db object
                try {
                    $dbField = $item->relObject($attributeName);
                } catch (LogicException $e) {
                    $dbField = $item->{$attributeName};
                }

                if (!$dbField) {
                    continue;
                }

                if (is_string($dbField) || is_array($dbField)) {
                    $doc->{$this->toSnakeCase($attributeName)} = $dbField;
                } elseif ($dbField instanceof DBForeignKey) {
                    $doc->{$this->toSnakeCase($attributeName)} = $dbField->Value;
                } elseif ($dbField->exists() || $dbField instanceof DBBoolean) {
                    if ($dbField instanceof RelationList || $dbField instanceof DataObject) {
                        // has-many, many-many, has-one
                        $this->exportAttributesFromRelationship($item, $attributeName, $doc);
                    } else {
                        // db-field, if it's a date then use the timestamp since we need it
                        $hasContent = true;

                        switch (get_class($dbField)) {
                            case DBDate::class:
                            case DBDatetime::class:
                                $value = $dbField->getTimestamp();
                                break;
                            case DBBoolean::class:
                                $value = $dbField->getValue();
                                break;
                            case DBHTMLText::class:
                                $fieldData = $dbField->Plain();
                                $fieldLength = mb_strlen($fieldData, '8bit');

                                if ($fieldLength > $maxFieldSize) {
                                    $maxIterations = 100;
                                    $i = 0;

                                    while ($hasContent && $i < $maxIterations) {
                                        $block = mb_strcut(
                                            $fieldData,
                                            $i * $maxFieldSize,
                                            $maxFieldSize - 1
                                        );

                                        if ($block) {
                                            $attributes->push($attributeName .'_Block'. $i, $block);
                                        } else {
                                            $hasContent = false;
                                        }

                                        $i++;
                                    }
                                } else {
                                    $value = $fieldData;
                                }
                                break;
                            default:
                                $value = @$dbField->forTemplate();
                        }

                        if ($hasContent) {
                            $doc->{$this->toSnakeCase($attributeName)} = $value;
                        }
                    }
                }
            }
        }

        $item->invokeWithExtensions('updateAppSearchAttributes', $doc);

        return $doc;
    }

    /**
     * Retrieve all the attributes from the related object that we want to add
     * to this record.
     * Checks the config for index_relationship_titles_only to see how relationships should be indexed:
     * - array of titles - Example: ["Buildings & equipment", "Plants", "Environment", "Animals"]
     * - array map of IDs and titles. Example of what's indexed in AppSearch:
     * ["55" => "Buildings & equipment", "46" => "Plants"]
     *
     * @param DataObject            $item
     * @param string                $relationship
     * @param \SilverStripe\ORM\Map $attributes
     */
    public function exportAttributesFromRelationship($item, $relationship, $doc)
    {
        try {
            $data = [];

            $related = $item->{$relationship}();

            if (!$related || !$related->exists()) {
                return;
            }

            $index_relationship_titles_only = Config::inst()->get(
                AppSearchObjectExtension::class,
                'index_relationship_titles_only'
            );

            if (is_iterable($related)) {
                if ($index_relationship_titles_only) {
                    $relationshipAttributes = $related->column('Title');
                } else {
                    foreach ($related as $relatedObj) {
                        $relationshipAttributes = new Map(ArrayList::create());
                        $relationshipAttributes->push('objectID', $relatedObj->ID);
                        $relationshipAttributes->push('objectTitle', $relatedObj->Title);
                    }
                    $relationshipAttributes = $relationshipAttributes->toArray();
                }

                if ($item->hasMethod('updateAppSearchRelationshipAttributes')) {
                    $item->updateAppSearchRelationshipAttributes($relationshipAttributes, $relatedObj);
                }

                $data[] = $relationshipAttributes;
            } else {
                if ($index_relationship_titles_only) {
                    $relationshipAttributes = [$related->Title];
                } else {
                    $relationshipAttributes = new Map(ArrayList::create());
                    $relationshipAttributes->push('objectID', $related->ID);
                    $relationshipAttributes->push('objectTitle', $related->Title);
                    $relationshipAttributes = $relationshipAttributes->toArray();
                }

                if ($item->hasMethod('updateAppSearchRelationshipAttributes')) {
                    $item->updateAppSearchRelationshipAttributes($relationshipAttributes, $related);
                }

                $data = $relationshipAttributes;
            }

            $doc->{$this->toSnakeCase($relationship)} = $data;
        } catch (Throwable $e) {
            Injector::inst()->create(LoggerInterface::class)->error($e);
        }
    }

    /**
     * Remove an item ID from the index. As this would usually be when an object
     * is deleted in Silverstripe we cannot rely on the object existing.
     *
     * @param string $appsearchID
     */
    public function deleteItem($appsearchID)
    {
        $item = DataObject::get()->find('AppSearchID', $appsearchID);

        if (!$item || !$item->isInDB()) {
            return false;
        }

        $engine = self::getService()->getEngine();
        $appSearch = self::getService()->getAppSearch();

        $result = $appSearch->deleteDocuments(
            new Request\DeleteDocuments(
                $engine,
                [$appsearchID]
            )
        );
        print_r($result->asArray());

//        if (isset($result['errors']) && count($result['errors']) > 0) {
//            self::logIndexError($result['errors']);
//        } else {
//            self::logRemoveFromIndex();
//        }

        return true;
    }

    /**
     * Remove multiple items from AppSearch index.
     *
     * @param array|null $ids An array of SwiftType IDs to be removed
     * @return array|null
     */
    public static function deleteMultipleFromIndex(array $ids = null)
    {
        $engine = self::getService()->getEngine();
        $appSearch = self::getService()->getAppSearch();
        $result = null;

        if ($appSearch && $engine && $ids) {
            $result = $appSearch->deleteDocuments(
                new Request\DeleteDocuments(
                    $engine,
                    $ids
                )
            );
        }

        return $result;

        // TODO: log errors for each or just use the deleteItem()???
    }

    /**
     * Generate an index ID for use in AppSearch indexing.
     * Since only one engine is used, the ID must be unique across models.
     * The $environment variable is further used to differentiate indices.
     *
     * @param $item         SS DataObject
     * @return string       AppSearch index ID
     */
    public function generateAppSearchIndexID($item)
    {
        $environment = $this->getService()->getEnvironment();

        $idBase = '';
        if ($environment) {
            $idBase = $environment . '-';
        }

        if ($item->hasMethod('ShortName')) {
            return $idBase . $item->ShortName() . '-' . $item->ID;
        }
        return $idBase . $item->config()->table_name . '-' . $item->ID;
    }

    /**
     * Get the 'short name' of the model's ClassName.
     *
     * @param $item         SS DataObject
     * @return string       class name
     */
    public function parsedClassName($item)
    {
        if ($item->hasMethod('ShortName')) {
            return $item->ShortName();
        }
        return $item->config()->table_name;
    }

    /**
     * Checks ShowInSearch value before allowing it to be indexed.
     *
     * @param $item         SS DataObject
     * @return boolean      Whether the item should be indexed
     */
    private function shouldBeIndexed($item) {
        if ($item->hasField('ShowInSearch')) {
            return $item->ShowInSearch;
        }

        return true;
    }

    /**
     * Change the input to snake case.
     * For use in the AppSearch index field name.
     *
     * @param $input
     * @return string
     */
    public function toSnakeCase($input) {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $input));
    }

    /**
     * Logs the index when in debug mode.
     *
     * @param $item         SS DataObject
     */
    private function logAsIndexed($item)
    {
        Injector::inst()->get(LoggerInterface::class)
            ->debug('Indexed ' . $this->parsedClassName($item) . ' with ID ' . $item->ID);
    }

    /**
     * Logs the index removal when in debug mode.
     *
     * @param $item         SS DataObject
     */
    private function logRemoveFromIndex($item)
    {
        Injector::inst()->get(LoggerInterface::class)
            ->debug('Removed from index ' . $this->parsedClassName($item) . ' with ID ' . $item->ID);
    }

    /**
     * Logs the index error to SS.
     *
     * TODO: display actual errors too?
     * @param array $errors
     * @param $item         SS DataObject
     */
    private function logIndexError(array $errors, $item)
    {
        Injector::inst()->get(LoggerInterface::class)
            ->error('Failed to index ' . $this->parsedClassName($item) . ' with ID ' . $item->ID);
    }
}
