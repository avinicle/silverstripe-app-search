<?php

namespace Pikselin\AppSearch\Tasks;

use Pikselin\AppSearch\Services\IndexFileConfiguration;
use Pikselin\AppSearch\Services\Traits\FileConfigurationAware;
use SilverStripe\Assets\File;
use SilverStripe\Assets\Folder;
use SilverStripe\Assets\Image;
use SilverStripe\Control\Director;
use SilverStripe\Core\Convert;
use SilverStripe\Dev\BuildTask;
use SilverStripe\ORM\DB;
use SilverStripe\Security\Permission;

/**
 * Update the ShowInSearch value of all existing records in the File class.
 * Sets all folders and images to not be searchable, because ShowInSearch is true by default,
*  and sets all files to the value specified by IndexFileConfiguration's indexable_default_value directive.
 *
 * No adverse effect when run more than once but be very careful as it will change all file records.
 *
 * You can use this task as a base to tweak the ShowInSearch values of other classes.
 *
 * TODO: add extra checks/steps before this is run (if this is necessary?)
 */
class UpdateShowInSearchTask extends BuildTask
{
    use FileConfigurationAware;

    protected $enabled = true;

    protected $title = 'Update the ShowInSearch value of all existing file records';

    protected $description = 'DANGEROUS TASK: Update the ShowInSearch value of all existing records in the File class. '
    . 'Sets all folders and images to not be searchable, because ShowInSearch is true by default, '
    . "and sets all files to the value specified by IndexFileConfiguration's indexable_default_value directive. "
    . "Useful when applying this module to existing sites and existing files don't have the right values. ";

    private static $segment = 'UpdateShowInSearchTask';

    // This is an array, so it's easy to add more tables as necessary but note that setting the ShowInSearch value
    // for image and folders also use this list.
    protected $tables = [
        'File',
        'File_Live',
        'File_Versions',
    ];

    /**
     * UpdateShowInSearchTask constructor
     *
     * @param IndexFileConfiguration $config
     */
    public function __construct(IndexFileConfiguration $config) {
        parent::__construct();
        $this->setFileConfiguration($config);
    }

    public function run($request)
    {
        if (!Permission::check('ADMIN')) {
            printf(Director::is_cli() ? "%s\n\n" : '<h2>%s</h2>', "You must have admin privileges to run this.");
            die;
        }

        if (!Director::is_cli()) {
            ob_start('nl2br');
        }

        printf(Director::is_cli() ? "%s\n" : '<p>%s</p>', 'Updating images and folders ShowInSearch values');

        // Always uncheck the images and folders ShowInSearch checkbox
        $folderAndImageClassList= [
            Folder::class,
            Image::class,
        ];

        foreach ($this->tables as $table) {
            DB::query(sprintf(
                "UPDATE %s "
                . "SET ShowInSearch = %s "
                . "WHERE `ClassName` in ('%s')",
                $table,
                0,
                implode("','", array_map(
                        'SilverStripe\Core\Convert::raw2sql',
                        $folderAndImageClassList)
                )
            ));

            printf(Director::is_cli() ? "%s\n" : '%s<br/>', 'Updated ' . DB::affected_rows()
                . ' rows from '. $table . '.');
        }

        printf(Director::is_cli() ? "%s\n" : '<p>%s</p>', 'Updating files ShowInSearch values');

        // Grab ShowInSearch default value from config
        $showInSearchValue = $this->getFileConfiguration()->ShowInSearchDefaultValue();
        $showInSearchValue = $showInSearchValue ? 1 :0;

        // Update files ShowInSearch value
        foreach ($this->tables as $table) {
            DB::query(sprintf(
                "UPDATE %s "
                . "SET ShowInSearch = %s "
                . "WHERE `ClassName` = '%s'",
                $table,
                $showInSearchValue,
                Convert::raw2sql(File::class)
            ));

            printf(Director::is_cli() ? "%s\n" : '%s<br/>', 'Updated ' . DB::affected_rows()
                . ' rows from '. $table . '.');
        }

        if (!Director::is_cli()) {
            ob_end_flush();
        }
    }
}
