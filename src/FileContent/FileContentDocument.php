<?php

namespace Pikselin\AppSearch\FileContent;

use Pikselin\AppSearch\Services\FileParser;
use Pikselin\AppSearch\Services\IndexFileConfiguration;
use Pikselin\AppSearch\Services\Traits\FileConfigurationAware;
use Serializable;
use SilverStripe\Assets\File;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Extensible;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\DB;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\SearchService\DataObject\DataObjectDocument;
use SilverStripe\SearchService\Exception\IndexConfigurationException;
use SilverStripe\SearchService\Interfaces\DocumentAddHandler;
use SilverStripe\SearchService\Interfaces\DocumentInterface;
use SilverStripe\SearchService\Interfaces\DocumentMetaProvider;
use SilverStripe\SearchService\Interfaces\DocumentRemoveHandler;
use SilverStripe\SearchService\Interfaces\IndexingInterface;
use SilverStripe\SearchService\Service\IndexConfiguration;
use SilverStripe\SearchService\Service\Traits\ConfigurationAware;
use SilverStripe\Security\Member;
use SilverStripe\Versioned\Versioned;

/**
 * The DocumentInterface is the fundamental contract that documents must adhere to in order to work within this system.
 * How Files and the actual file contents should be indexed.
 */
class FileContentDocument implements
    DocumentInterface,
//    Serializable,
    DocumentMetaProvider,
    DocumentRemoveHandler,
    DocumentAddHandler
{
    use Injectable;
    use Extensible;
    use Configurable;
    use ConfigurationAware;
    use FileConfigurationAware;

    /**
     * @var string
     * @config
     */
    private static $file_content_field = 'file_content';

    /**
     * Prefixed to the file id, which becomes the identifier indexed to AppSearch.
     * @var string
     * @config
     */
    private static $file_id_base = 'file-';

    /**
     * @var File file data object
     */
    private $file;

    /**
     * @var FileParser
     */
    private $fileParser;

    /**
     * @var bool
     */
    private $shouldFallbackToLatestVersion = false;

    /**
     * @var array
     */
    private static $dependencies = [
        'IndexService' => '%$' . IndexingInterface::class,
        'Configuration' => '%$' . IndexConfiguration::class,
        'FileConfiguration' => '%$' . IndexFileConfiguration::class,
        'FileParser' => '%$' .  FileParser::class,
    ];

    /**
     * FileContentDocument constructor to set the file whose content will be indexed to AppSearch.
     * @param File $file
     */
    public function __construct(File $file)
    {
        $this->setFile($file);
    }

    /**
     * @return File
     */
    public function getFile(): File
    {
        return $this->file;
    }

    /**
     * @return FileParser|null
     */
    public function getFileParser(): ?FileParser
    {
        return $this->fileParser;
    }

    /**
     * @param FileParser $fileParser
     * @return $this
     */
    public function setFileParser(FileParser $fileParser): self
    {
        $this->fileParser = $fileParser;

        return $this;
    }

    /**
     * @param File $file
     * @return $this
     */
    public function setFile(File $file)
    {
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
     * @param bool $fallback
     * @return $this
     */
    public function setShouldFallbackToLatestVersion(bool $fallback = true): FileContentDocument
    {
        $this->shouldFallbackToLatestVersion = $fallback;

        return $this;
    }

    /**
     * Check a whole of bunch of stuff to see if the contents of this file should be indexed.
     * If this method returns true, it is allowed in indexes. If not, it should not only be blocked from insertion
     * into the index, but also removed if it exists.
     *
     * @return bool
     */
    public function shouldIndex(): bool
    {
        $file = $this->getFile();

        // If an anonymous user can't view it
        $isPublic = Member::actAs(null, function () use ($file) {
            return $file->canView();
        });

        if (!$isPublic) {
            return false;
        }

        // "ShowInSearch" field
        if ($file->hasField('ShowInSearch') && !$file->ShowInSearch) {
            return false;
        }

        // Dataobject is only in draft
        if ($file->hasExtension(Versioned::class) && !$file->isLiveVersion()) {
            return false;
        }

        // Indexing is globally disabled
        if (!$this->getConfiguration()->isEnabled()) {
            return false;
        }

        if (empty($this->getConfiguration()->getIndexesForDocument($this))) {
            return false;
        }

        // File indexing is globally disabled
        if (!$this->getFileConfiguration()->isFileContentIndexingEnabled()) {
            return false;
        }

        if (empty($this->getConfiguration()->getIndexesForDocument($this))) {
            return false;
        }

        // Extension override
        $results = $file->invokeWithExtensions('canIndexInSearch');
        if (!empty($results)) {
            return min($results) != false;
        }

        return true;
    }

    /**
     * Documents are largely stateless, but they should preserve their indexed status. This can be a date or a boolean
     * value, or you can just leave this as a noop. This is mostly useful in the bulk indexing tasks that rely on
     * when the document was last indexed.
     *
     * @param bool $isDeleted
     */
    public function markIndexed(bool $isDeleted = false): void
    {
        $schema = DataObject::getSchema();
        $table = $schema->tableForField($this->getFile()->ClassName, 'SearchIndexed');

        if ($table) {
            $newValue = $isDeleted ? 'null' : "'" . DBDatetime::now()->Rfc2822() . "'";
            $newIdentifier = $isDeleted ? 'null' : "'" . $this->getIdentifier() . "'";
            DB::query(sprintf(
                "UPDATE %s "
                    . "SET SearchIndexed = %s, "
                    . "AppSearchID = %s "
                    . "WHERE ID = %s",
                $table,
                $newValue,
                $newIdentifier,
                $this->getFile()->ID
            ));

            if ($this->getFile()->hasExtension(Versioned::class) && $this->getFile()->hasStages()) {
                DB::query(sprintf(
                    "UPDATE %s_Live "
                    . "SET SearchIndexed = %s, "
                    . "AppSearchID = %s "
                    . "WHERE ID = %s",
                    $table,
                    $newValue,
                    $newIdentifier,
                    $this->getFile()->ID
                ));
            }
        }
    }

    /**
     * Gets the name of the class that contains the content provided to this document. For example,
     * DataObjectDocument returns the ClassName property of the DataObject that was passed to its constructor.
     *
     * @return string
     */
    public function getSourceClass(): string
    {
        return get_class($this->file);
    }

    /**
     * Generates a map of all the fields and values which will be sent.
     * Converts the document into an array, mapping field names to their values.
     *
     * @return array
     * @throws \Exception
     */
    public function toArray(): array
    {
        if ($this->getFile()->hasExtension(Versioned::class)) {
            $file = Versioned::withVersionedMode(function () {
                Versioned::set_stage(Versioned::LIVE);
                return DataObject::get_by_id($this->getSourceClass(), $this->getFile()->ID);
            });
        } else {
            $file = DataObject::get_by_id(
                $this->getSourceClass(),
                $this->getFile()->ID
            );
        }

        if (!$file || !$file->exists()) {
            throw new IndexConfigurationException(
                sprintf(
                    "Unable to index %s with ID %d: dataobject not found",
                    $this->getSourceClass(),
                    $this->getFile()->ID
                )
            );
        }

        $data = [];

        // Parse file contents and add it to array of fields to be indexed.
        $fileContentField = $this->config()->get('file_content_field');
        if ($this->getFileParser()) {
            $fileContent = $this->getFileParser()->getFileContent($file);
            $data[$fileContentField] = $fileContent;
        }

        /**
         * Index the fields set in the config/yml file
         * includedClasses:
         *   SilverStripe\Assets\File:
         *     fields:
         *       title:
         *         property: Title
         *       link:
         *         property: URL
         */
        $fields = IndexConfiguration::singleton()->getFieldsForClass(
            $this->getSourceClass()
        );

        foreach ($fields as $field) {
            // e.g. "title"
            $name = $field->getSearchFieldName();
            // e.g. "FileContent"
            $prop = $field->getProperty();
            // e.g. 'getFileContent()'
            $method = 'get' . $prop;
            $data[$name] = $this->file->$method();
        }

        // File specific customisation
        $file->invokeWithExtensions('updateSearchAttributes', $data);

        // Universal customisation
        $this->extend('updateSearchAttributes', $data);

        return $data;
    }

    /**
     * Add meta fields to the index for this object.
     *
     * @return array
     */
    public function provideMeta(): array
    {
        $baseClassField = DataObjectDocument::config()->get('base_class_field');
        $recordIDField = DataObjectDocument::config()->get('record_id_field');

        return [
            $baseClassField => $this->getFile()->baseClass(),
            $recordIDField => $this->getFile()->ID,
        ];
    }

    /**
     * @param string $event
     */
    public function onAddToSearchIndexes(string $event): void
    {
        if ($event === DocumentAddHandler::AFTER_ADD) {
            $this->markIndexed();
        }
    }

    /**
     * @param string $event
     */
    public function onRemoveFromSearchIndexes(string $event): void
    {
        if ($event === DocumentRemoveHandler::AFTER_REMOVE) {
            $this->markIndexed(true);
        }
    }

    /**
     * @return string|null
     */
    public function serialize(): ?string
    {
        return serialize([
            'className' => $this->getFile()->baseClass(),
            'id' => $this->getFile()->ID ?: $this->getFile()->OldID,
            'fallback' => $this->shouldFallbackToLatestVersion,
        ]);
    }

    /**
     * @param string $serialized
     * @throws Exception
     */
    public function unserialize($serialized): void
    {
        $data = unserialize($serialized);
        $dataObject = DataObject::get_by_id($data['className'], $data['id']);
        if (!$dataObject && DataObject::has_extension($data['className'], Versioned::class)
            && $data['fallback']) {
            // get the latest version - usually this is an object that has been deleted
            $dataObject = Versioned::get_latest_version(
                $data['className'],
                $data['id']
            );
        }
        if (!$dataObject) {
            throw new Exception(sprintf('File: %s does not exist', $data['id']));
        }
        $this->setFile($dataObject);
        foreach (static::config()->get('dependencies') as $name => $service) {
            $method = 'set' . $name;
            $this->$method(Injector::inst()->get($service));
        }
    }
}
