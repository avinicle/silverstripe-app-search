<?php

namespace Pikselin\AppSearch\PageTypes;

use Elastic\SiteSearch\Client\ClientBuilder;
use Page;
use PageController;
use Pikselin\AppSearch\Services\AppSearchQuerier;
use SilverStripe\Assets\File;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormAction;
use SilverStripe\Forms\TextField;
use SilverStripe\ORM\ArrayList;
use SilverStripe\ORM\FieldType\DBText;
use SilverStripe\ORM\PaginatedList;
use SilverStripe\View\ArrayData;

class SearchResultsPageController extends PageController
{
    const RESULTS_PER_PAGE = 1;

    public function index(HTTPRequest $request)
    {
        // quick check to see if a search has been triggered
        // if not, we can tell the template not to worry about the Results data
        if (!$request->getVar('search')) {
            return [
                'Results' => FALSE,
            ];
        }

        $searchText = $request->getVar('search');

        // figure out where we're at if paginating
        // SS paginated lists start at 0 but AppSearch current page should start at 1
        $page = ($request->getVar('start'))
            ? (int)$request->getVar('start') + 1
            : 1;

        // are we including documents? if not, only include pages that have SiteTree record_base_class
        $includeDocs = ($request->getVar('includeDocs') === 'yes')
            ? []
            : ['record_base_class' => SiteTree::class];

        try {
            $searchParams = [
                // pagination parameters
                'page' => [
                    'size' => self::RESULTS_PER_PAGE,
                    'current' => $page
                ],
                // filters
                'filters' => $includeDocs,
                // result fields to fetch
                'result_fields' => [
                    'source_class'=> [
                        'raw' => []
                    ],
                    'record_id'=> [
                        'raw' => []
                    ],
                    'title'=> [
                        'raw' => []
                    ],
                    'link'=> [
                        'raw' => []
                    ],
                    'page_content' => [
                        'snippet' => [
                            'size' => 300,
                            'fallback' => true
                        ],
                        'raw' => []
                    ],
                    'file_type'=> [
                        'raw' => []
                    ],
                    'filename'=> [
                        'raw' => []
                    ]
                ]
            ];

//            $paginatedList = Injector::inst()->get(AppSearchQuerrier::class)->fetchResults(
//                trim($request->getVar('search')),
//                $searchParams
//            );
//            var_dump($paginatedList);
//            die('moo');

            // use the AppSearchQuerrier service to do the search
            $searchResponse = Injector::inst()->get(AppSearchQuerier::class)->search(
                trim($searchText),
                $searchParams
            );
        } catch (\Exception $e) {
            return ['Results' => false, 'isSearch' => true];
        }

//        return [
//            'Results' => $paginatedList,
//            'Search' => $search,
//            'isSearch' => TRUE,
//        ];

//        if ($searchResponse['info']['page']['total_result_count'] < 1) {
//            return ['Results' => $Results, 'isSearch' => TRUE];
//        }

        $paginatedList = PaginatedList::create($this->parseResults($searchResponse['results']));

        if ($searchResponse && $searchResponse['meta']) {
            $paginatedList = $paginatedList
                ->setCurrentPage($searchResponse['meta']['page']['current']-1)
                ->setTotalItems($searchResponse['meta']['page']['total_results'])
                ->setLimitItems(false)
                ->setPageStart(($searchResponse['meta']['page']['current'] * $searchResponse['meta']['page']['size']) -1)
                ->setPageLength($searchResponse['meta']['page']['size']);
        }

        return [
            'Info' => $this->parseInfo($searchResponse['meta']),
            'Results' => $paginatedList,
            'Search' => $searchText,
            'isSearch' => true,
        ];
    }

    /**
     * /**
     * Figures out the 'to', 'from' and 'total' template variables
     *
     * @param $Pages
     * @param false $link
     * @param false $params
     *
     * @return \SilverStripe\View\ArrayData
     */
    public function parseInfo(array $meta, $link = FALSE, $params = FALSE)
    {
        // get the meta info from the AppSearch meta array
        $total = $meta['page']['total_results'];
        $total_pages = $meta['page']['total_pages'];
        $current_page =  $meta['page']['current'];
        $per_page = $meta['page']['size'];

        // get the 'to' based on current page times per_page
        $showing_to = $current_page * $per_page;

        // the 'from' number must be the above, but minus per-page
        // (and plus one for the offset)
        $showing_from = $showing_to - $per_page + 1;

        // if our 'to' is greater than the total, we must be on the last page of
        // results, so just use the total
        if ($showing_to > $total) {
            $showing_to = $total;
        }

        // send it back as a nice data array for use in the front-end
        return ArrayData::create([
            'Total' => $total,
            'CurrentPage' => $current_page,
            'ShowingFrom' => $showing_from,
            'ShowingTo' => $showing_to,
        ]);
    }

    /**
     * Format our file size for the template
     *
     * @param $Size
     *
     * @return string|string[]
     */
    public function TidyFileSize($Size)
    {
        return str_replace(' ', '', $Size);
    }

    /**
     * Format our file extension for the template
     *
     * @param $Size
     *
     * @return string|string[]
     */
    public function TidyFileExtension($extension)
    {
        return strtoupper($extension);
    }

    public function FileFontAwesomeClass($extension)
    {
        $extension = strtolower($extension);
        $options = [
            'xlsx' => 'csv',
            'xls' => 'csv',
            'csv' => 'csv',
            'doc' => 'word',
            'docx' => 'word',
            'txt' => 'word',
            'ppt' => 'powerpoint',
            'pptx' => 'powerpoint',
            'pdf' => 'pdf',
        ];
        return $options[$extension] ?? false;
    }

    private function parseFile($url)
    {
        $arrURLParts = explode('/', $url);
        if (!in_array('assets', $arrURLParts)) {
            return FALSE;
        }
        $FileFileName = implode('/', array_slice($arrURLParts, array_search('assets', $arrURLParts) + 1));
        $File = File::get()->filter('FileFileName', $FileFileName)->first();
        return $File;
    }

    /**
     * Takes the results array from AppSearch and turns it into an
     * ArrayList for use in the front-end template
     *
     * @param $Pages
     *
     * @return \SilverStripe\ORM\ArrayList
     */
    public function parseResults(array $results)
    {
        $resultsList = ArrayList::create();

        foreach ($results as $result) {
            // try to grab the object in SS
            $className = isset($result['source_class']['raw']) ? $result['source_class']['raw'] : null;
            $id = isset($result['record_id']['raw']) ? $result['record_id']['raw'] : null;

            // no classname or ID from the search result so ignore this item
            if (!$id || !$className) {
                continue;
            }

            $record = $className::get()->byId($id);
            if ($record && $record->canView()) {
//                $records->push($record);


                // get body, and truncate if it's too long (using highlighted version if available)
                $Body = isset($result['page_content']['snippet']) ? $result['page_content']['snippet'] : '';
//                $Body = $this->checkForHighlight($result, 'page_content');
                if (strlen($Body) > 500) {
                    $Body = $this->truncateBody($Body);
                }

                $Link = isset($result['link']['raw']) ? $result['link']['raw'] : '';


//                // get local URL so every link isn't an external link
//                if (isset($result['ID'])) {
//                    $localPage = Page::get_by_id($result['ID']);
//                    $Link = (!empty($localPage->ID))
//                        ? $this->getLanguageLink($result, $localPage)
//                        : $result['url']; // fall back to this, probably because we're testing on a different database from the site the engine is pointed at and the page doesn't exist locally
//                } else {
//                    $Link = $result['url']; // we use the full URL if it's a document
//                }

                $resultsList->push([
                    'Title' => isset($result['title']['raw']) ? $result['title']['raw'] : '',
                    'Body' => $Body,
                    'Link' => $Link,
//                    'Score' => $result['_score'],
//                    'File' => $this->parseFile($result['url']),
//                    'UpdatedAtShort' => date('d M Y', strtotime($result['updated_at'])),
//                    'UpdatedAtLong' => date('d F Y', strtotime($result['updated_at'])),
//                    'Type' => isset($result['_type']) ? $result['_type'] : FALSE,
                ]);
            }
        }
        return $resultsList;
    }

    /**
     * HTML-safe way of truncating body text if we've decided it's too long
     *
     * @param $Body
     *
     * @return string
     */
    public function truncateBody($Body)
    {
        return DBText::create_field('HTMLText', $Body)
            ->Summary(100);
    }

    /**
     * The main search form
     *
     * @return \SilverStripe\Forms\Form
     */
    public function SearchForm()
    {
        $fields = FieldList::create();

        // add our text search
        $fields->push(
            TextField::create('search', 'Search keyword')
                ->addExtraClass('standard-input form-text st-default-search-input')
                ->setAttribute('size', '20')
                ->setName('search')
                ->setFieldHolderTemplate('Forms/Searchfield_holder')
        );

        $includeDocs = CheckboxField::create('includeDocs', 'Include documents (PDFs, spreadsheets)')
            ->setFieldHolderTemplate('Forms/Checkbox_holder');

        // our 'include docs' toggle
        $fields->push($includeDocs);

        $form = Form::create(
            $this,
            'SearchForm',
            $fields,
            FieldList::create(
                FormAction::create('filter', 'Search')
                    ->setUseButtonTag(TRUE)
                    ->setName('submit')
                    ->setAttribute('class', 'button'),
            )
        );
        $form->setTemplate('Forms/Form_SearchForm');

        // change to $_GET so we can paginate
        $form->setFormMethod('GET');

        // set the action to the current page
        $form->setFormAction($this->Link());

        // disable security token
        $form->disableSecurityToken();

        // load any form data
        $form->loadDataFrom($this->request->requestVars());

        return $form;
    }
}
