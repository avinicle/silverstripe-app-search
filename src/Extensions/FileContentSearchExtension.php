<?php
//
//namespace Pikselin\AppSearch\Extensions;
//
//use DNADesign\Elemental\Models\BaseElement;
//use Pikselin\AppSearch\Services\FileParser;
//use Pikselin\AppSearch\Services\IndexFileConfiguration;
//use Pikselin\AppSearch\Services\Traits\FileConfigurationAware;
//use SilverStripe\Core\Config\Configurable;
//use SilverStripe\Core\Injector\Injectable;
//use SilverStripe\Core\Injector\Injector;
//use SilverStripe\ORM\ArrayList;
//use SilverStripe\ORM\DataExtension;
//use SilverStripe\SearchService\Service\Traits\BatchProcessorAware;
//use SilverStripe\SearchService\Service\Traits\ConfigurationAware;
//use SilverStripe\SearchService\Service\Traits\ServiceAware;
//
//class FileContentSearchExtension extends DataExtension
//{
//    use Configurable;
//    use Injectable;
////    use ServiceAware;
//    use FileConfigurationAware;
////    use BatchProcessorAware;
//
//    /**
//     * FileContentSearchExtension constructor.
//     *
//     * @param IndexFileConfiguration $config
//     */
//    public function __construct(IndexFileConfiguration $config) {
//        parent::__construct();
//        $this->setFileConfiguration($config);
//    }
//
//    public function onAfterPublish()
//    {
//        if ($this->getFileConfiguration()->isFileContentIndexingEnabled()) {
////            $file = $this->owner->Document();
////            echo $file->getSourceURL() . "<br>";
////            echo $file->getURL() . "<br>";
////            echo $file->getAbsoluteURL() . "<br>";
////            echo $file->getFileType() . "<br>";
////            echo $file->getMimeType() . "<br>";
////            echo $file->getExtension() . "<br>";
//
////            $parser = Injector::inst()->get(FileParser::class);
////            $parser->getFileContent($file);
////            die('moo');
////            $this->owner->addToIndexes();
//        }
//    }
//
//    /**
//     * Get a specific type of elemental block
//     *
//     * @param $type - full classname of the block you want to retrieve
//     * @param bool $first_only - just one, or all? defaults to all
//     *
//     * @return \SilverStripe\ORM\ArrayList
//     */
//    function getElementalBlockByType(string $type, bool $first_only = false) {
//        $ElementalBlocks = $this->getElementalAndVirtualBlocks();
//        $FilteredList = $ElementalBlocks->filterAny('ClassName', $type);
//
//        if ($first_only) {
//            return $FilteredList->first();
//        }
//        return $FilteredList;
//    }
//
//    function getElementalAndVirtualBlocks(): ArrayList {
//
//        // get this page's elemental blocks
//        $ElementalBlocks = BaseElement::get()
//            ->filter('ParentID', $this->owner->ElementalAreaID);
//
//        $Elements = [];
//
//        // loop over our blocks
//        foreach ($ElementalBlocks as $ElementalBlock) {
//
//            // if we're a virtual block, add the linked element
//            if ($ElementalBlock->ClassName === ElementVirtual::class) {
//                $Elements[] = $ElementalBlock->LinkedElement();
//            } // otherwise we're a normal old elemental block (hopefully extended from ElementMPI)
//            else {
//                $Elements[] = $ElementalBlock;
//            }
//        }
//
//        return ArrayList::create($Elements);
//    }
//}
