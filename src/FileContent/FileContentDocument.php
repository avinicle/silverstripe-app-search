<?php

namespace Pikselin\AppSearch\FileContent;

use Pikselin\AppSearch\Services\Traits\FileConfigurationAware;
use SilverStripe\Assets\File;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Extensible;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\ORM\DataObject;
use SilverStripe\SearchService\Extensions\SearchServiceExtension;
use SilverStripe\SearchService\Interfaces\DocumentInterface;
use SilverStripe\SearchService\Interfaces\IndexingInterface;
use SilverStripe\SearchService\Service\IndexConfiguration;
use SilverStripe\SearchService\Service\PageCrawler;
use SilverStripe\SearchService\Service\Traits\ConfigurationAware;
use SilverStripe\SearchService\Service\Traits\ServiceAware;

class FileContentDocument implements
    DocumentInterface
{
    use Injectable;
    use Extensible;
    use Configurable;
    use FileConfigurationAware;
//    use ServiceAware;

    /**
     * @var string
     * @config
     */
    private static $document_type_field = 'document_type';

    /**
     * @var string
     * @config
     */
    private static $file_type_field = 'file_type';

    /**
     * @var string
     * @config
     */
    private static $file_content_field = 'file_content';

    /**
     * Prefixed to the file id along with a dash, which becomes the identifier indexed to AppSearch.
     * @var string
     * @config
     */
    private static $file_id_base = 'file-';

    /**
     * @var File file data object
     */
    private $file;

    /**
     * @var array
     */
    private static $dependencies = [
        'IndexService' => '%$' . IndexingInterface::class,
        'Configuration' => '%$' . IndexConfiguration::class,
    ];

    /**
     * FileContentDocument constructor to set the file whose content will be indexed to AppSearch.
     * @param File $file
     */
    public function __construct(File $file)
    {
        $this->file = $file;
    }

    /**
     * @return File
     */
    public function getFile(): File
    {
        return $this->file;
    }

    public function setDataObject(File $file)
    {
        // TODO: this might not be needed because we're not indexing files on create?
//        if (!$file->hasExtension(SearchServiceExtension::class)) {
//            throw new InvalidArgumentException(sprintf(
//                'File %s does not have the %s extension',
//                get_class($file),
//                SearchServiceExtension::class
//            ));
//        }
        $this->file = $file;

        return $this;
    }

    /**
     * Identifier for this file.
     * Value indexed in the 'id' field on AppSearch.
     *
     * @return string
     */
    public function getIdentifier(): string
    {
        return $this->config()->get('file_id_base') . $this->getFile()->ID;
    }

    /**
     * Check:
     * - file permissions
     * TODO: check if admin/system runs a job, file permissions should be for standard user
     * - ShowInSearch value (it's a DB column of the File table)
     * - TODO: check if it's in SS protected folder (default protected folder: public/assets/.protected) or is that
     * done by canView()?
     *
     * @return bool
     */
    public function shouldIndex(): bool
    {
        if ($this->getFile()->canView() &&
            $this->getFile()->ShowInSearch) {
            return true;
        }

        return false;
    }

    public function markIndexed(): void
    {

    }

    public function getSourceClass(): string
    {
        return get_class($this->file);
    }

    public function toArray(): array
    {
        $data = [];

        return $data;
    }
}
