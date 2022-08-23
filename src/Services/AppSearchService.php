<?php

namespace Pikselin\AppSearch\Services;

use Elastic\AppSearch\Client\ClientBuilder;
use Elastic\EnterpriseSearch\Client;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\SearchService\Extensions\SearchServiceExtension;
use SilverStripe\SearchService\Interfaces\IndexingInterface;

/**
 * Created our own AppSearchService because app-search-php is deprecated but silverstripe-search-service
 * still uses it.
 *
 * TODO: It contains enterprise-search-php module code but it doesn't seem to work at this point.
 */
class AppSearchService
{
    use Injectable;

    public $privateAPIKey = '';

    public $apiEndpoint = '';

//    public $engineName = '';

//    /**
//     * Identifier to be able to filter results. Example values:
//     * - LocalMachineA
//     * - UAT
//     * - prod
//     *
//     * @var string
//     */
//    public $appSearchEnvironment = '';

    protected $client;

    protected $appSearch;

    protected $engine;

//    protected $environment;

    /**
     * Instantiate a client based on the elastic app-search module.
     *
     * @return Client|null
     */
    public function getClient()
    {
        if (!$this->client) {
            if (!$this->privateAPIKey) {
                throw new Exception('No private API key configured for ' . self::class);
            }

            if (!$this->apiEndpoint) {
                throw new Exception('No API endpoint configured for ' . self::class);
            }

            // enterprise-search-php module code - but it doesn't seem to work
//            $this->client = new Client([
//                'host' => $this->apiEndpoint,
//                'app-search' => [
//                    'token' => $this->privateAPIKey
//                ]
//            ]);

            // elastic/app-search-php (deprecated, but works) code
            $clientBuilder = ClientBuilder::create($this->apiEndpoint, $this->privateAPIKey);
            $this->client = $clientBuilder->build();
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
            // Grab the index from the silverstripe-search-service
            $configuration = SearchServiceExtension::singleton()->getConfiguration();

            // Grab the first index; assuming there is only per site at this point.
            $engineName = array_key_first($configuration->getIndexes());
            // Make sure it's the index for the right env
            $engineName = \SilverStripe\SearchService\Services\AppSearch\AppSearchService::environmentizeIndex($engineName);

            if (!$engineName) {
                throw new Exception('No engine found');
            }

            $this->engine = $engineName;
        }

        return $this->engine;
    }

//    /**
//     * Defaults to the SS_ENVIRONMENT_TYPE value if not configured as it's fairly important to distinguish
//     * between environments at the very least but this should be properly set in the .env file so that the index
//     * doesn't get mixed up.
//     *
//     * @return string
//     */
//    public function getEnvironment()
//    {
//        if (!$this->environment) {
//            if (!$this->appSearchEnvironment) {
//                $this->environment = Environment::getEnv('SS_ENVIRONMENT_TYPE');
//            }
//
//            $this->environment = $this->appSearchEnvironment;
//        }
//
//        return $this->environment;
//    }
}
