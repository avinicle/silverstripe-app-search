<?php

namespace Pikselin\AppSearch\FileContent;

use SilverStripe\Assets\File;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\SearchService\Interfaces\DocumentFetchCreatorInterface;
use SilverStripe\SearchService\Interfaces\DocumentFetcherInterface;

/**
 * Another layer to the fetching involves mapping a given class name to a fetching service.
 * These creators must implement the DocumentFetchCreatorInterface specification.
 *
 * The fetch creator can now be registered.
 * Example:
 *   SilverStripe\SearchService\Service\DocumentFetchCreatorRegistry:
 *     constructor:
 *       fileContent: '%$Pikselin\AppSearch\FileContent\FileContentFetchCreator'
 */
class FileContentFetchCreator implements DocumentFetchCreatorInterface
{
    use Injectable;

    /**
     * Returns true if this fetcher should be used for the given class.
     *
     * @param string $className
     * @return bool
     */
    public function appliesTo(string $className): bool
    {
        return $className == File::class;
    }

    /**
     * Given a $class parameter and a cutoff time for the source content,
     * create the appropriate DocumentFetcherInterface instance.
     *
     * @param string $class
     * @return DocumentFetcherInterface
     */
    public function createFetcher(string $class): DocumentFetcherInterface
    {
        return FileContentFetcher::create($class);
    }
}
