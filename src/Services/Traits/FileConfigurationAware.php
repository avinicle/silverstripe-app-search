<?php

namespace Pikselin\AppSearch\Services\Traits;

use Pikselin\AppSearch\Services\IndexFileConfiguration;

trait FileConfigurationAware
{
    /**
     * @var IndexFileConfiguration
     */
    private $fileConfiguration;

    /**
     * @param IndexFileConfiguration $config
     * @return $this
     */
    public function setFileConfiguration(IndexFileConfiguration $config): self
    {
        $this->fileConfiguration = $config;
        return $this;
    }

    /**
     * @return IndexFileConfiguration
     */
    public function getFileConfiguration(): IndexFileConfiguration
    {
        return $this->fileConfiguration;
    }
}
