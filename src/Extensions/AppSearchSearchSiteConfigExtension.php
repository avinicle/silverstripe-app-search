<?php
//
//namespace Pikselin\AppSearch\Extensions;
//
//use SilverStripe\Forms\CheckboxField;
//use SilverStripe\Forms\FieldList;
//use SilverStripe\Forms\LiteralField;
//use SilverStripe\Forms\TextField;
//use SilverStripe\ORM\DataExtension;
//
//class AppSearchSearchSiteConfigExtension extends DataExtension
//{
//    private static $db = [
//        'AppSearchEnabled' => 'Boolean',
//        'AppSearchAPIKey' => 'Varchar',
//        'AppSearchHost' => 'Varchar',
//        'AppSearchEngine' => 'Varchar',
//        'AppSearchEnv' => 'Varchar',
//    ];
//
//    public function updateCMSFields(FieldList $fields): void
//    {
//        // AppSearch Search Tab
//        $fields->addFieldsToTab(
//            'Root.AppSearchSearch',
//            [
//                LiteralField::create(
//                    '',
//                    '<h3>AppSearch search settings</h3>
//                    <h4>This is a danger zone! Do not change anything here unless you know what you are doing.</h4>'
//                ),
//                CheckboxField::create('AppSearchEnabled', 'AppSearch search enabled')
//                    ->setDescription('Turning this off will mean that search is disabled and JS will not be loaded.'),
//                TextField::create('AppSearchAPIKey', 'Swiftype API key'),
//                TextField::create('SwiftypeHost', 'Swiftype host')
//                    ->setDescription('Example: https://host-nscf1b.api.swiftype.com'),
//                TextField::create('SwiftypeEngine', 'Swiftype engine'),
//                TextField::create('SwiftypeEnv', 'Swiftype environment identifier')
//                    ->setDescription('Identifier to separate results for each environment. Example values:'
//                    . ' "devAlocal", "devBlocal", "uat", "prod". <br> Does not overwrite the .env variable. If not'
//                    . ' configured anywhere, it will default to the value of the "SS_ENVIRONMENT_TYPE" env variable.')
//            ]
//        );
//    }
//}
