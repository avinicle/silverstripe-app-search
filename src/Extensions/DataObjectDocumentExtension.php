<?php

namespace Pikselin\AppSearch\Extensions;

use SilverStripe\Core\Extension;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\DB;
use SilverStripe\Versioned\Versioned;

class DataObjectDocumentExtension extends Extension
{
    /**
     * This is an extension point from the silverstripe-search-service module, and it's the only place
     * where we can update the AppSearchID field. It's not the best place to put this code in because at this point
     * the document has not been added to the index yet.
     *
     * This should apply to Files and SiteTree objects or any other class that applies the SearchServiceExtension.
     *
     * This function isn't called when a page should be removed from index. As a result, the AppSearchID field
     * can have a value even if it has been removed from the index.
     *
     * TODO: solve these issues:
     * - this should really only be processed when the object is actually added to the index
     * - actually grab the id from the AppSearch
     * - remove the value when object is removed from index
     * (mitigated by the onBeforePublish() in AppSearchDataObjectExtension)
     *
     * @param $attributes
     * @return void
     */
    public function updateSearchAttributes(&$attributes)
    {
        $schema = DataObject::getSchema();
        $table = $schema->tableForField($this->owner->getDataObject()->ClassName, 'SearchIndexed');
        $dataObject = $this->owner->getDataObject();

        // Determine identifier
        $identifier = $this->owner->shouldIndex() ? "'" . $this->owner->getIdentifier() . "'": 'null';

        // Update the AppSearchID values.
        // (A direct db update means the LastEdited isn't updated.)
        if ($table) {
            DB::query(sprintf(
                "UPDATE %s "
                . "SET AppSearchID = %s "
                . "WHERE ID = %s",
                $table,
                $identifier,
                $dataObject->ID
            ));

            if ($dataObject->hasExtension(Versioned::class) && $dataObject->hasStages()) {
                DB::query(sprintf(
                    "UPDATE %s_Live "
                    . "SET AppSearchID = %s "
                    . "WHERE ID = %s",
                    $table,
                    $identifier,
                    $dataObject->ID
                ));
            }
        }
    }
}
