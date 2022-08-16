<?php

namespace Pikselin\AppSearch\Extensions;

use Pikselin\AppSearch\Services\IndexFileConfiguration;
use Pikselin\AppSearch\Services\Traits\FileConfigurationAware;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\ORM\DataExtension;

/**
 * Add AppSearch fields to the File data object
 */
class AppSearchFileExtension extends DataExtension
{
    use Configurable;
    use FileConfigurationAware;

    private static $db = [
        'AppSearchID' => 'Varchar',
        'SearchIndexed' => 'Datetime'
    ];

    /**
     * AppSearchFileExtension constructor
     *
     * @param IndexFileConfiguration $config
     */
    public function __construct(IndexFileConfiguration $config) {
        parent::__construct();
        $this->setConfiguration($config);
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
        return $this->getConfiguration()->ShowInSearchDefaultValue();
    }
}
