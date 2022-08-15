<?php

namespace Pikselin\AppSearch\PageTypes;

use Page;

class SearchPage extends Page
{
    private static $description = 'Search results page';
    private static $singular_name = 'Search page';
    private static $plural_name = 'Search pages';
    private static $can_be_root = TRUE;
    private static $icon_class = 'font-icon-p-search';
    private static $table_name = 'SearchPage';

    private static $allowed_children = [];

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        // Remove elemental area if it exists
        $fields->removeByName('ElementalArea');

        return $fields;
    }
}
