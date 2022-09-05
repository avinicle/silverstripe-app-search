<?php

namespace Pikselin\AppSearch\Extensions;

use SilverStripe\Core\Extensible;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\ReadonlyField;
use SilverStripe\ORM\DataExtension;
use SilverStripe\SearchService\Service\IndexConfiguration;
use SilverStripe\SearchService\Service\Traits\ConfigurationAware;

/**
 * - Add/re-arrange search-related fields for DataObject admin forms.
 * - Remove AppSearchID value if ShowInSearch has been unchecked.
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
     * Remove AppSearchID value if ShowInSearch has been unchecked.
     * This is because the function where the AppSearchID is updated isn't called
     * when a page should be removed from index.
     *
     * @return void
     * @throws \SilverStripe\ORM\ValidationException
     */
    public function onBeforePublish()
    {
        $showInSearch = $this->owner->dbObject('ShowInSearch');

        if (!$showInSearch->getValue()) {
            $this->owner->AppSearchID = null;
            $this->owner->write();
        }
    }
}
