<?php

namespace Pikselin\AppSearch\Extensions;

use Pikselin\AppSearch\PageTypes\SearchResultsPage;
use SilverStripe\Core\Extension;
use SilverStripe\ORM\DataObject;

class AppSearchResultsPageControllerExtension extends Extension
{
    /**
     * Link to the search page (and there can only be one) for use in header search form.
     *
     * @return mixed
     */
    public function SearchPageLink() {
        if (DataObject::get_one(SearchResultsPage::class)) {
            return SearchResultsPage::get()->first()->Link();
        }
    }
}
