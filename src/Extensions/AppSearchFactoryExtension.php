<?php

namespace Pikselin\AppSearch\Extensions;

use Pikselin\AppSearch\Services\IndexFileConfiguration;
use Pikselin\AppSearch\Services\Traits\FileConfigurationAware;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\ReadonlyField;

/**
 * Update form for File data object to display the new fields.
 */
class AppSearchFactoryExtension extends Extension
{
    use Configurable;
    use FileConfigurationAware;

    /**
     * AppSearchFactoryExtension constructor
     *
     * @param IndexFileConfiguration $config
     */
    public function __construct(IndexFileConfiguration $config) {
        parent::__construct();
        $this->setConfiguration($config);
    }

    public function updateFormFields(FieldList $fields)
    {
        if ($this->getConfiguration()->isFileContentIndexingEnabled()) {
            $fields->findOrMakeTab('Editor.Search', 'Search');

            $showInSearchField = CheckboxField::create('ShowInSearch', 'Allow file to be searchable?');
            $fields->addFieldToTab('Editor.Search', $showInSearchField);

            $searchIndexedField = ReadonlyField::create(
                'SearchIndexed',
                _t(__CLASS__.'.LastIndexed',
                    'Last indexed in search')
            );
            $fields->addFieldToTab('Editor.Search', $searchIndexedField);

            $appSearchIDField = ReadonlyField::create(
                'AppSearchID', 'AppSearch ID'
            );
            $fields->addFieldToTab('Editor.Search', $appSearchIDField);
        }
    }
}
