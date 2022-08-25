<?php

namespace Pikselin\AppSearch\Services;

use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Extensible;
use SilverStripe\Core\Injector\Injectable;

class IndexFileConfiguration
{
    use Configurable;
    use Injectable;
    use Extensible;

    /**
     * @var bool
     * @config
     */
    private static $enabled = true;

    /**
     * The default value of the ShowInSearch checkbox.
     *
     * @var bool
     * @config
     */
    private static $indexable_default_value = true;

    /**
     * @var string
     * @config
     */
    private static $file_content_field = 'file_content';

    /**
     * @return bool
     */
    public function isFileContentIndexingEnabled(): bool
    {
        return $this->config()->get('enabled');
    }

    /**
     * @return bool
     */
    public function ShowInSearchDefaultValue(): bool
    {
        return $this->config()->get('indexable_default_value');
    }

    /**
     * @return string
     */
    public function FileContentField(): string
    {
        return $this->config()->get('file_content_field');
    }
}
