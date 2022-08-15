<?php

namespace Pikselin\AppSearch\Services;

use Elastic\EnterpriseSearch\AppSearch\Request;
use Elastic\EnterpriseSearch\AppSearch\Schema;
use Psr\Log\LoggerInterface;
use SilverStripe\Core\Injector\Injector;

class AppSearchQuerier
{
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
    public function fetchResults($query = '', $searchParameters = [])
    {
        $engine = self::getService()->getEngine();
        $appSearch = self::getService()->getAppSearch();
        $results = false;

        try {
            $search = new Schema\SearchRequestParams();
            $search->query = $query;
//            examples:
//            $search->precision = 8;
//            $search->sort = [[Enum::KEY_IN_STOCK => 'desc'], [Enum::KEY_NET_PRICE => 'desc']];

            foreach ($searchParameters as $key => $value) {
                $search->{$key} = $value;
            }

            $results = $appSearch->search(
                new Request\Search($engine, $search)
            );

            print_r($results->asArray());
        } catch (Throwable $e) {
            Injector::inst()->get(LoggerInterface::class)->error($e);
        }

        return $results;
    }
}
