<?php

namespace Pikselin\AppSearch\Extensions;

use Pikselin\AppSearch\FileContent\FileContentDocument;
use Pikselin\AppSearch\Services\IndexFileConfiguration;
use Pikselin\AppSearch\Services\Traits\FileConfigurationAware;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\ORM\DataExtension;
use SilverStripe\SearchService\DataObject\DataObjectBatchProcessor;
use SilverStripe\SearchService\Service\IndexConfiguration;
use SilverStripe\SearchService\Service\Traits\BatchProcessorAware;
use SilverStripe\SearchService\Service\Traits\ConfigurationAware;
use SilverStripe\SearchService\Service\Traits\ServiceAware;
use SilverStripe\Versioned\Versioned;

/**
 * Extension for the File dataobject:
 *  - add AppSearch fields to the File data object
 *  - configurable default value for ShowInSearch
 *  - trigger indexing-related activities onPublish/onDelete and other such events
 */
class AppSearchFileExtension extends DataExtension
{
    use Configurable;
    use ConfigurationAware;
    use FileConfigurationAware;
    use BatchProcessorAware;
    use ServiceAware;

    private static $db = [
        'AppSearchID' => 'Varchar',
        'SearchIndexed' => 'Datetime'
    ];

    /**
     * AppSearchFileExtension constructor
     *
     * @param IndexFileConfiguration $fileConfig
     * @param IndexConfiguration $config
     * @param DataObjectBatchProcessor $batchProcessor
     */
    public function __construct(
        IndexFileConfiguration $fileConfig,
        IndexConfiguration $config,
        DataObjectBatchProcessor $batchProcessor
    ) {
        parent::__construct();
        $this->setFileConfiguration($fileConfig);
        $this->setConfiguration($config);
        $this->setBatchProcessor($batchProcessor);
    }

    /**
     * Set the default value of ShowInSearch, derived from the IndexFileConfiguration config.
     *
     * @return void
     */
    public function populateDefaults()
    {
        $this->ShowInSearch = $this->getShowInSearchDefaultValue();
        parent::populateDefaults();
    }

    /**
     * Grab default value of ShowInSearch from the IndexFileConfiguration config.
     *
     * @return bool
     */
    public function getShowInSearchDefaultValue(): bool
    {
        return $this->getFileConfiguration()->ShowInSearchDefaultValue();
    }

    /**
     * Add file contents into index on publish.
     *
     * @return void
     */
    public function onAfterPublish()
    {
        if ($this->getFileConfiguration()->isFileContentIndexingEnabled()) {
            $this->addToIndexes();
        }
    }

    /**
     * When unpublishing this item, remove from search
     */
    public function onAfterUnpublish(): void
    {
        $this->owner->removeFromIndexes();
    }

    /**
     * Before deleting this record ensure that it is removed from search.
     * @throws Exception
     */
    public function onAfterDelete()
    {
        if (!$this->owner->hasExtension(Versioned::class)) {
            $this->owner->removeFromIndexes();
        }
    }

    /**
    * Index the contents of this file into search or queue if configured to do so
    *
    * @return void
    */
    public function addToIndexes(): void
    {
        $document = FileContentDocument::create($this->owner);
        $this->getBatchProcessor()->addDocuments([$document]);
    }

    /**
     * Remove the contents of this file from search
     */
    public function removeFromIndexes(): void
    {
        $document = FileContentDocument::create($this->owner)->setShouldFallbackToLatestVersion();
        $this->getBatchProcessor()->removeDocuments([$document]);
    }
}
