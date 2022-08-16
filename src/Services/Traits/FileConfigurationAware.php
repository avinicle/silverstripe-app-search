<?php


namespace Pikselin\AppSearch\Services\Traits;

use Pikselin\AppSearch\Services\IndexFileConfiguration;

trait FileConfigurationAware
{
    /**
     * @var IndexFileConfiguration
     */
    private $configuration;

    /**
     * @param IndexFileConfiguration $config
     * @return $this
     */
    public function setConfiguration(IndexFileConfiguration $config): self
    {
        $this->configuration = $config;
        return $this;
    }

    /**
     * @return IndexFileConfiguration
     */
    public function getConfiguration(): IndexFileConfiguration
    {
        return $this->configuration;
    }
}
