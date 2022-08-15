<?php

namespace Pikselin\AppSearch\Extensions;

use Pikselin\AppSearch\PageTypes\SearchPage;
use SilverStripe\Core\Extension;
use SilverStripe\ORM\DataObject;

class AppSearchPageControllerExtension extends Extension
{
    /**
     * Link to the search page (and there can only be one) for use in header search form.
     *
     * @return mixed
     */
    public function SearchPageLink() {
        if (DataObject::get_one(SearchPage::class)) {
            return SearchPage::get()->first()->Link();
        }
    }
}
