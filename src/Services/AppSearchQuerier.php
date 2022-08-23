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
use SilverStripe\SearchService\Exception\IndexingServiceException;
use SilverStripe\View\ArrayData;

class AppSearchQuerier
{
    use Injectable;
    use Configurable;

    protected $engine;

    protected $client;

    protected $appSearch;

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
     * ['filters' => [['class' = > 'Page'], ['environment' => 'uat']]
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

    public function fetchResults($query = '', $searchParameters = [])
    {
        $searchResponse = $this->search($query, $searchParameters);
//echo "<pre>";
//var_dump($searchResponse);
//        echo "</pre>";
//        die('moo');

        $records = ArrayList::create();

        if ($searchResponse && isset($searchResponse['results'])) {
            $parsedResults = $this->parseResults($searchResponse['results']);

//            foreach ($searchResponse['results'] as $result) {
//                $className = isset($result['source_class']) ? $result['source_class'] : null;
//                $id = isset($result['record_id']) ? $result['record_id'] : null;
//
//                if (!$id || !$className) {
//                    continue;
//                }
//
//                try {
//                    $record = $className::get()->byId($id);
//
//                    if ($record && $record->canView()) {
//                        $records->push($record);
//                    }
//                } catch (Throwable $e) {
//                    Injector::inst()->get(LoggerInterface::class)->notice($e);
//                }
//            }
        }

        $output = PaginatedList::create($parsedResults);

        if ($searchResponse && $searchResponse['meta']) {
            $output = $output->setCurrentPage($searchResponse['meta']['page']['current'] + 1)
                ->setTotalItems($searchResponse['meta']['page']['total_results'])
                ->setLimitItems(false)
                ->setPageStart($searchResponse['meta']['page']['current'] * $searchResponse['meta']['page']['size'])
                ->setPageLength($searchResponse['meta']['page']['size']);
        }

        return $output;
    }

    public function parseResults(array $results)
    {
        $resultsList = ArrayList::create();

        foreach ($results as $result) {
            // try to grab the object in SS
            $className = isset($result['source_class']['raw']) ? $result['source_class']['raw'] : null;
            $id = isset($result['record_id']['raw']) ? $result['record_id']['raw'] : null;

            // no classname or ID from the search result so ignore this item
            if (!$id || !$className) {
                continue;
            }

            $record = $className::get()->byId($id);
            if ($record && $record->canView()) {
//                $records->push($record);


                // get body, and truncate if it's too long (using highlighted version if available)
                $Body = isset($result['page_content']['snippet']) ? $result['page_content']['snippet'] : '';
//                $Body = $this->checkForHighlight($result, 'page_content');
                if (strlen($Body) > 500) {
                    $Body = $this->truncateBody($Body);
                }

                $Link = isset($result['link']['raw']) ? $result['link']['raw'] : '';


//                // get local URL so every link isn't an external link
//                if (isset($result['ID'])) {
//                    $localPage = Page::get_by_id($result['ID']);
//                    $Link = (!empty($localPage->ID))
//                        ? $this->getLanguageLink($result, $localPage)
//                        : $result['url']; // fall back to this, probably because we're testing on a different database from the site the engine is pointed at and the page doesn't exist locally
//                } else {
//                    $Link = $result['url']; // we use the full URL if it's a document
//                }

                $resultsList->push([
                    'Title' => isset($result['title']['raw']) ? $result['title']['raw'] : '',
                    'Body' => $Body,
                    'Link' => $Link,
//                    'Score' => $result['_score'],
//                    'File' => $this->parseFile($result['url']),
//                    'UpdatedAtShort' => date('d M Y', strtotime($result['updated_at'])),
//                    'UpdatedAtLong' => date('d F Y', strtotime($result['updated_at'])),
//                    'Type' => isset($result['_type']) ? $result['_type'] : FALSE,
                ]);
            }
        }
        return $resultsList;
    }

    /**
     * HTML-safe way of truncating body text if we've decided it's too long
     *
     * @param $Body
     *
     * @return string
     */
    public function truncateBody($Body)
    {
        return DBText::create_field('HTMLText', $Body)
            ->Summary(100);
    }

    /**
     * Figures out the 'to', 'from' and 'total' template variables
     *
     * @param $Pages
     * @param false $link
     * @param false $params
     *
     * @return \SilverStripe\View\ArrayData
     */
    public function parseInfo(array $meta, $link = FALSE, $params = FALSE)
    {
        // get the basic info from the Swiftype info array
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

        if (!$link) {
            $link = $this->Link();
        }

        if (!$params) {
            $params = $this->requestParams;
        }

        $pagination = $this->generatePagination($total_pages, $current_page, $link, $params);

        // send it back as a nice data array for use in the front-end
        return ArrayData::create([
            'Total' => $total,
            'CurrentPage' => $current_page,
            'ShowingFrom' => $showing_from,
            'ShowingTo' => $showing_to,
            'Pagination' => $pagination,
        ]);
    }

//    /**
//     * @param array|null $result
//     * @throws IndexingServiceException
//     */
//    private function handleError(?array $result)
//    {
//        if (!is_array($result)) {
//            return;
//        }
//
//        $errors = array_column($result, 'errors');
//        if (empty($errors)) {
//            return;
//        }
//        $allErrors = [];
//        foreach ($errors as $errorGroup) {
//            $allErrors = array_merge($allErrors, $errorGroup);
//        }
//        if (empty($allErrors)) {
//            return;
//        }
//
////        Injector::inst()->get(LoggerInterface::class)->error($e);
//        throw new IndexingServiceException(sprintf(
//            'AppSearch API error: %s',
//            print_r($allErrors, true)
//        ));
//    }
}
