<?php

namespace Pikselin\AppSearch\PageTypes;

use Page;
use SilverStripe\Forms\HTMLEditor\HTMLEditorField;
use SilverStripe\Forms\NumericField;
use SilverStripe\Forms\TextField;

class SearchResultsPage extends Page
{
    private static $description = 'Search results page';
    private static $singular_name = 'Search results page';
    private static $plural_name = 'Search pages';
    private static $can_be_root = TRUE;
    private static $icon_class = 'font-icon-p-search';
    private static $table_name = 'SearchResultsPage';

    private static $allowed_children = [];

    private static $db = [
        'ResultsPerPage' => 'Int',
        'KeywordsPlaceholderText' => 'Varchar',
        'NoResultsContent' => 'HTMLText',
    ];

    private static $defaults = [
        'ResultsPerPage' => 10,
    ];

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        // Remove elemental area if it exists
        $fields->removeByName('ElementalArea');

        $resultsPerPage = NumericField::create('ResultsPerPage', 'Results per page');
        $resultsPerPage->setDescription('Defaults to 10 if not set.');
        $fields->addFieldsToTab("Root.Main", $resultsPerPage);

        $keywordsPlaceholderText = TextField::create('KeywordsPlaceholderText', 'Search terms placeholder');
        $keywordsPlaceholderText->setDescription("Optional placeholder text for the input field");
        $fields->addFieldsToTab("Root.Main", $keywordsPlaceholderText);

        $noResultsContent = HTMLEditorField::create('NoResultsContent', 'No results content');
        $noResultsContent->setDescription('Copy that displays when no results have been found.');
        $noResultsContent->setRows(5);
        $fields->addFieldsToTab("Root.Main", $noResultsContent);

        return $fields;
    }
}
