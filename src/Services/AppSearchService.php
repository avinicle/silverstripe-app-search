<?php

namespace Pikselin\AppSearch\Services;

use Elastic\EnterpriseSearch\Client;
use SilverStripe\Core\Environment;
use SilverStripe\Core\Injector\Injectable;

class AppSearchService
{
    use Injectable;

    public $privateAPIKey = '';

    public $apiEndpoint = '';

    public $engineName = '';

    /**
     * Identifier to be able filter results. Example values:
     * - LocalMachineA
     * - UAT
     * - prod
     *
     * @var string
     */
    public $appSearchEnvironment = '';

    protected $client;

    protected $appSearch;

    protected $engine;

    protected $environment;

    /**
     * Instantiate a client based on the elastic app-search module.
     *
     * @return Client|null
     */
    public function getClient()
    {
//        $SiteConfig = SiteConfig::current_site_config();
//        $apiKey = $SiteConfig->AppSearchAPIKey;
//        $apiHost = $SiteConfig->AppSearchHost;

        if (!$this->client) {
            if (!$this->privateAPIKey) {
                throw new Exception('No private API key configured for ' . self::class);
            }

            if (!$this->apiEndpoint) {
                throw new Exception('No API endpoint configured for ' . self::class);
            }

            $this->client = new Client([
                'host' => $this->apiEndpoint,
                'app-search' => [
                    'token' => $this->privateAPIKey
                ]
            ]);
        }

        return $this->client;
    }

    /**
     * Instantiate appSearch from the client.
     *
     * @return \Elastic\EnterpriseSearch\AppSearch\Endpoints
     */
    public function getAppSearch()
    {
        if (!$this->appSearch) {
            $this->appSearch = $this->getClient()->appSearch();
        }

        return $this->appSearch;
    }

    /**
     * Get the AppSearch engine name for this site.
     *
     * @return string
     */
    public function getEngine()
    {
        if (!$this->engine) {
            if (!$this->engineName) {
                throw new Exception('No engine name configured for ' . self::class);
            }

            $this->engine = $this->engineName;
        }

        return $this->engine;
    }

    /**
     * Defaults to the SS_ENVIRONMENT_TYPE value if not configured as it's fairly important to distinguish
     * between environments at the very least but this should be properly set in the .env file so that the index
     * doesn't get mixed up.
     *
     * @return string
     */
    public function getEnvironment()
    {
        if (!$this->environment) {
            if (!$this->appSearchEnvironment) {
                $this->environment = Environment::getEnv('SS_ENVIRONMENT_TYPE');
            }

            $this->environment = $this->appSearchEnvironment;
        }

        return $this->environment;
    }
}
