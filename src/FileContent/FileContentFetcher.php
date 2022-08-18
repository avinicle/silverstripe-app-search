<?php

namespace Pikselin\AppSearch\FileContent;

use SilverStripe\Assets\File;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\DataObject;
use SilverStripe\SearchService\DataObject\DataObjectDocument;
use SilverStripe\SearchService\Interfaces\DocumentFetcherInterface;
use SilverStripe\SearchService\Interfaces\DocumentInterface;

/**
 * A fetching service is responsible for three things:
 *  - Getting the content for documents given some parameters
 *  - Reporting metadata about the content source
 *  - Creating a document instance based on an array of data coming from the search service
 */
class FileContentFetcher implements DocumentFetcherInterface
{
    /**
     * Check that this is File data object.
     *
     * @param string $class
     */
    public function __construct(string $class)
    {
        if (!is_subclass_of($class, File::class)) {
            throw new InvalidArgumentException(sprintf(
                '%s is not a subclass of %s',
                $class,
                File::class
            ));
        }

        $this->class = $class;
    }

    /**
     * This should return a list of the source content (file) objects given the pagination parameters.
     *
     * @param int|null $limit
     * @param int|null $offset
     * @return DocumentInterface[]
     */
    public function fetch(?int $limit = 20, ?int $offset = 0): array
    {
        $list = $this->createDataList($limit, $offset);
        $docs = [];
        foreach ($list as $record) {
            $docs[] = FileContentDocument::create($record);
        }

        return $docs;
    }

    /**
     * This method should return the total number of documents to fetch.
     * It is used for batching jobs, particularly in bulk indexing.
     *
     * @return int
     */
    public function getTotalDocuments(): int
    {
        return $this->createDataList()->count();
    }

    /**
     * @param int|null $limit
     * @param int|null $offset
     * @return DataList
     */
    private function createDataList(?int $limit = null, ?int $offset = null): DataList
    {
        $list = DataList::create($this->class);
        return $list->limit($limit, $offset);
    }

    /**
     * Generate the document to be indexed to search.
     * When a document is fetched from the search service, it comes back in a plain array structure.
     * This method converts that data to a first-class DocumentInterface.
     *
     * @param array $data
     * @return DocumentInterface|null
     */
    public function createDocument(array $data): ?DocumentInterface
    {
        $idField = DataObjectDocument::config()->get('record_id_field');
        $ID = $data[$idField] ?? null;

        if (!$ID) {
            throw new InvalidArgumentException(sprintf(
                'No %s field found: %s',
                $idField,
                print_r($data, true)
            ));
        }

        $dataObject = DataObject::get_by_id($this->class, $ID);
        if (!$dataObject) {
            return null;
        }

        return FileContentDocument::create($dataObject);
    }
}
