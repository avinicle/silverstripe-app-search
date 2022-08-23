<?php

namespace Pikselin\AppSearch\Services;

use Elastic\EnterpriseSearch\AppSearch\Request;
use Elastic\EnterpriseSearch\AppSearch\Schema;
use Elastic\EnterpriseSearch\Client;
use Psr\Log\LoggerInterface;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\ORM\ArrayList;
use SilverStripe\ORM\FieldType\DBText;
use SilverStripe\ORM\PaginatedList;
use SilverStripe\View\ArrayData;

/**
 * AppSearch search-related functions.
 *
 * TODO:
 * Has enterprise-search-php module code but that doesn't seem to work. We'll have to use that at some point though
 * because elastic/app-search-php is deprecated.
 */
class AppSearchQuerier
{
    use Injectable;
    use Configurable;

    /**
     * @var string
     */
    protected $engine;

    /**
     * @var Client|null
     */
    protected $client;

    protected $appSearch;

    /**
     * Set the AppSearch client and set the engine.
     */
    public function __construct()
    {
        $this->engine = self::getService()->getEngine();
        $this->client = self::getService()->getClient();
        $this->appSearch = self::getService()->getClient();
    }

    /**
     * Get AppSearch service via AppSearch
     *
     * @return AppSearchService
     */
    public static function getService()
    {
        return Injector::inst()->get(AppSearchService::class);
    }

    /**
     * Search AppSearch and return results.
     *
     * $searchParameters example:
     *        $searchParams = [
     *          // pagination parameters
     *          'page' => [
     *              'size' => self::RESULTS_PER_PAGE,
     *              'current' => $page
     *          ],
     *          // filters
     *          'filters' => $includeDocs,
     *          // result fields to fetch
     *          'result_fields' => [
     *              'source_class'=> [
     *                  'raw' => []
     *              ],
     *              'record_id'=> [
     *                  'raw' => []
     *              ],
     *              'title'=> [
     *                  'raw' => []
     *              ],
     *              'link'=> [
     *                  'raw' => []
     *              ],
     *          'page_content' => [
     *              'snippet' => [
     *                  'size' => 300,
     *                  'fallback' => true
     *              ],
     *              'raw' => []
     *          ]
     *      ];
     *
     * @param $query
     * @param $searchParameters
     * @return \Elastic\EnterpriseSearch\Response\Response|false
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    public function search($query = '', $searchParameters = [])
    {
        try {
            // enterprise-search-php module code
//            $search = new Schema\SearchRequestParams($query);
////            $search->query = $query;
////            examples:
////            $search->precision = 8;
////            $search->sort = [[Enum::KEY_IN_STOCK => 'desc'], [Enum::KEY_NET_PRICE => 'desc']];
//
//            foreach ($searchParameters as $key => $value) {
//                $search->{$key} = $value;
//            }
//
//            $results = $this->appSearch->search(
//                new Request\Search($this->engine, $search)
//            );

            // elastic/app-search-php (deprecated, but works) code
            return $this->appSearch->search($this->engine, $query, $searchParameters);
        } catch (Throwable $e) {
            Injector::inst()->get(LoggerInterface::class)->error($e);
        }
    }

    /**
     * Returns a paginated list of search results, with each item being the actual SS DataObject.
     *
     * @param $query
     * @param $searchParameters
     * @return PaginatedList
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    public function fetchResults($query = '', $searchParameters = [])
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
}
