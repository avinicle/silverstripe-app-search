<?php

namespace Pikselin\AppSearch\Extensions;

use Pikselin\AppSearch\Services\FileParser;
use Pikselin\AppSearch\Services\IndexFileConfiguration;
use Pikselin\AppSearch\Services\Traits\FileConfigurationAware;
use SilverStripe\Core\Extensible;
use SilverStripe\ORM\DataExtension;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\DB;
use SilverStripe\Versioned\Versioned;

/**
 * Extension for the File DataObject.
 * - configurable default value for ShowInSearch
 * - adds the file contents to the search index via the FileParser service set by injection.
 */
class AppSearchFileExtension extends DataExtension
{
    use Extensible;
    use FileConfigurationAware;

    /**
     * @var FileParser
     */
    public $fileParser;

    /**
     * @var array
     */
    private static $dependencies = [
        'fileConfiguration' => '%$' . IndexFileConfiguration::class,
        'fileParser' => '%$' .  FileParser::class,
    ];

    private static $db = [
        'AppSearchID' => 'Varchar',
    ];

    /**
     * Parse the contents of the file (pdf, doc, xls) via the file parser service
     * and adds it to the attributes to be indexed.
     *
     * This is an extension point from the silverstripe-search-service module to be able to add any other fields/
     * attributes to be indexed to search for this DataObject so it should just apply for Files.
     *
     * @param $attributes
     * @return void
     * @throws \Exception
     */
    public function updateSearchAttributes(&$attributes)
    {
        // Parse file contents and add it to array of fields to be indexed.
        $fileContentField = $this->getFileConfiguration()->FileContentField();
        if ($this->getFileParser()) {
            // Use the FileParser service
            $fileContent = $this->getFileParser()->getFileContent($this->owner);

            // Add it to the attributes to be indexed in DataObjectDocument.php
            $attributes[$fileContentField] = $fileContent;
        }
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
     * @return FileParser|null
     */
    public function getFileParser(): ?FileParser
    {
        return $this->fileParser;
    }

    /**
     * @param FileParser $fileParser
     * @return $this
     */
    public function setFileParser(FileParser $fileParser): self
    {
        $this->fileParser = $fileParser;

        return $this;
    }
}
