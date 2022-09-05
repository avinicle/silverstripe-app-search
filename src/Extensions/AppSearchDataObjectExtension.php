<?php

namespace Pikselin\AppSearch\Extensions;

use SilverStripe\Core\Extensible;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\ReadonlyField;
use SilverStripe\ORM\DataExtension;
use SilverStripe\SearchService\Service\IndexConfiguration;
use SilverStripe\SearchService\Service\Traits\ConfigurationAware;

/**
 * Add/re-arrange search-related fields for DataObject admin forms.
 */
class AppSearchDataObjectExtension extends DataExtension
{
    use Extensible;
    use ConfigurationAware;

    /**
     * @var array
     */
    private static $dependencies = [
        'configuration' => '%$' . IndexConfiguration::class,
    ];

    private static $db = [
        'AppSearchID' => 'Varchar',
    ];

    /**
     * Remove AppSearch fields from main tab as they will have their own tab in Settings.
     *
     * @param FieldList
     */
    public function updateCMSFields(FieldList $fields)
    {
        $fields->removeByName('SearchIndexed');
        $fields->removeByName('AppSearchID');
    }

    /**
     * AppSearch fields have their own tab in Settings.
     *
     * @param FieldList
     */
    public function updateSettingsFields(FieldList $fields)
    {
        if ($this->getConfiguration()->isEnabled()) {
            $fields->addFieldsToTab(
                'Root.Search',
                [
                    ReadonlyField::create('SearchIndexed', 'Last indexed in AppSearch'),
                    ReadonlyField::create('AppSearchID', 'AppSearch ID'),
                ]
            );
        }
    }

    /**
     * @throws Exception
     */
    public function onAfterPublish()
    {
        $this->owner->updateAppSearchID();
    }

    public function updateAppSearchID(): void
    {
        // remove AppSearchID value if ShowInSearch has been unchecked
    }
}
