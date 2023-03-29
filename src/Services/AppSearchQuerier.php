<?php

namespace Pikselin\AppSearch\Services;

use Elastic\EnterpriseSearch\AppSearch\Request;
use Elastic\EnterpriseSearch\AppSearch\Schema;
use Elastic\EnterpriseSearch\AppSearch\Schema\PaginationResponseObject;
use Elastic\EnterpriseSearch\AppSearch\Schema\SimpleObject;
use Elastic\EnterpriseSearch\Client;
use Psr\Log\LoggerInterface;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\ORM\ArrayList;
use SilverStripe\ORM\PaginatedList;
use SilverStripe\SearchService\Exception\IndexingServiceException;
use SilverStripe\SearchService\Extensions\SearchServiceExtension;
use SilverStripe\SearchService\Service\EnterpriseSearch\EnterpriseSearchService;
use SilverStripe\View\ArrayData;
use Throwable;

/**
 * AppSearch search-related functions.
 * - assumes there is only one index/engine (per environment)
 */
class AppSearchQuerier
{
    use Injectable;
    use Configurable;

    /**
     * EnterpriseSearch client
     * 
     * @var Client|null
     */
    private Client $client;

    /**
     * Set the EnterpriseSearch client
     */
    public function __construct(Client $client)
    {
        $this->setClient($client);
    }

    /**
     * Search AppSearch and return results.
     * Elastic docs: https://www.elastic.co/guide/en/app-search/current/search.html
     * Uses the enterprise-search-php search function.
     *
     * $searchParameters example:
     *        $searchParams = [
     *          // pagination parameters
     *          'page' => [
     *              'size' => 10,
     *              'current' => 1
     *          ],
     *          // filters
     *          'filters' => [
     *              'record_base_class' => SiteTree::class
     *          ],
     *          // result fields to fetch
     *          'result_fields' => [
     *              'source_class'=> [
     *                  'raw' => (object)[]
     *              ],
     *              'record_id'=> [
     *                  'raw' => (object)[]
     *              ],
     *              'title'=> [
     *                  'raw' => (object)[]
     *              ],
     *              'link'=> [
     *                  'raw' => (object)[]
     *              ],
     *          'page_content' => [
     *              'snippet' => [
     *                  'size' => 300,
     *                  'fallback' => true
     *              ],
     *              'raw' => (object)[]
     *          ]
     *      ];
     *
     * @param string $query Search keywords/terms
     * @param array $searchParameters See example above
     * @return array|mixed|void|null
     * @throws IndexingServiceException
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    public function search(string $query = '', array $searchParameters = [])
    {
        try {
            // transform query and search params as per Schema\SearchRequestParams
            // example usage:
            // $search->precision = 8;
            // $search->sort = [[Enum::KEY_IN_STOCK => 'desc'], [Enum::KEY_NET_PRICE => 'desc']];
            $search = new Schema\SearchRequestParams($query);
            $search->query = $query;

            foreach ($searchParameters as $key => $value) {
                switch ($key) {
                    // 'page' should be a Schema\PaginationResponseObject as specified in Schema\SearchRequestParams
                    case 'page':
                        $page = new Schema\PaginationResponseObject();
                        foreach ($value as $k => $v) {
                            $page->{$k} = $v;
                        }
                        $search->{$key} = $page;
                        break;
                    case 'search_fields':
                        // TODO: not currently used so we'll ignore this for now.
                        // and also because nothing is specified in Schema\SearchFields
                        break;
                    default:
                        if (!empty($v)) {
                            // should be a Schema\SimpleObject as specified in Schema\SearchRequestParams
                            $obj = new Schema\SimpleObject();
                            foreach ($value as $k => $v) {
                                $obj->{$k} = json_decode(json_encode($v));
                            }
                            $search->{$key} = $obj;
                        }
                        break;
                }
            }

            // determine the engine/index to search from
            $configuration = SearchServiceExtension::singleton()->getConfiguration();
            // we're assuming there's only one index/engine so just grab the first one from the config
            foreach ($configuration->getIndexes() as $index => $data) {
                $engine = EnterpriseSearchService::environmentizeIndex($index);
                break;
            }

            // do the search
            if (isset($engine) && $engine) {
                $response = $this->getClient()->appSearch()
                    ->search(
                        new Request\Search($engine, $search)
                    )
                    ->asArray();

                // there doesn't seem to be a way to get the API error message but just adding this in anyway.
                $this->handleError($response);

                return $response;
            }

            // TODO: this should probably indicate a "no engine" found message
            return null;
        } catch (Throwable $e) {
            Injector::inst()->get(LoggerInterface::class)->error($e);
        }
    }

    /**
     * Returns a paginated list of search results, with each item being the actual SS DataObject.
     *
     * @param string $query
     * @param array $searchParameters
     * @return PaginatedList
     * @throws IndexingServiceException
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    public function fetchResults(string $query = '', array $searchParameters = [])
    {
        $searchResponse = $this->search($query, $searchParameters);

        $records = ArrayList::create();

        if ($searchResponse && isset($searchResponse['results'])) {
            foreach ($searchResponse['results'] as $result) {
                $className = isset($result['source_class']['raw']) ? $result['source_class']['raw'] : null;
                $id = isset($result['record_id']['raw']) ? $result['record_id']['raw'] : null;

                if (!$id || !$className) {
                    continue;
                }

                try {
                    $record = $className::get()->byId($id);

                    if ($record && $record->canView()) {
                        $records->push($record);
                    }
                } catch (Throwable $e) {
                    Injector::inst()->get(LoggerInterface::class)->notice($e);
                }
            }
        }

        $output = PaginatedList::create($records);

        if ($searchResponse && $searchResponse['meta']) {
            $output = $output
                ->setCurrentPage($searchResponse['meta']['page']['current'] - 1)
                ->setTotalItems($searchResponse['meta']['page']['total_results'])
                ->setLimitItems(false)
                ->setPageStart(($searchResponse['meta']['page']['current'] * $searchResponse['meta']['page']['size']) -1)
                ->setPageLength($searchResponse['meta']['page']['size']);
        }

        return $output;
    }

    /**
     * Figures out the 'to', 'from' and 'total' template variables
     *
     * @param array $meta AppSearch results meta array
     * @return \SilverStripe\View\ArrayData
     */
    public static function parseInfo(array $meta)
    {
        // get the meta info from the AppSearch meta array
        $total = $meta['page']['total_results'];
        $total_pages = $meta['page']['total_pages'];
        $current_page =  $meta['page']['current'];
        $per_page = $meta['page']['size'];

        // get the 'to' based on current page times per_page
        $showing_to = $current_page * $per_page;

        // the 'from' number must be the above, but minus per-page
        // (and plus one for the offset)
        $showing_from = $showing_to - $per_page + 1;

        // if our 'to' is greater than the total, we must be on the last page of
        // results, so just use the total
        if ($showing_to > $total) {
            $showing_to = $total;
        }

        // send it back as a nice data array for use in the front-end
        return ArrayData::create([
            'Total' => $total,
            'CurrentPage' => $current_page,
            'ShowingFrom' => $showing_from,
            'ShowingTo' => $showing_to,
        ]);
    }

    /**
     * @return Client
     */
    public function getClient(): Client
    {
        return $this->client;
    }

    /**
     * @param Client $client
     * @return AppSearchQuerier
     */
    private function setClient(Client $client): AppSearchQuerier
    {
        $this->client = $client;

        return $this;
    }

    /**
     * This doesn't seem to work at the moment because the underlying Elastic calls just doesn't seem to
     * return errors. Leaving this anyway.
     *
     * @throws IndexingServiceException
     */
    private function handleError(?array $responseBody): void
    {
        if (!is_array($responseBody)) {
            return;
        }

        $errors = array_column($responseBody, 'errors');

        if (!$errors) {
            return;
        }

        $allErrors = [];

        foreach ($errors as $errorGroup) {
            $allErrors = array_merge($allErrors, $errorGroup);
        }

        if (!$allErrors) {
            return;
        }

        $message = sprintf(
            'EnterpriseSearch API error: %s',
            print_r($allErrors, true)
        );

        Injector::inst()->get(LoggerInterface::class)->error($message);

        throw new IndexingServiceException($message);
    }
}
