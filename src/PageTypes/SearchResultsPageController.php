<?php

namespace Pikselin\AppSearch\PageTypes;

use PageController;
use Pikselin\AppSearch\Services\AppSearchQuerier;
use SilverStripe\Assets\File;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormAction;
use SilverStripe\Forms\TextField;
use SilverStripe\ORM\ArrayList;
use SilverStripe\ORM\FieldType\DBText;
use SilverStripe\ORM\PaginatedList;

class SearchResultsPageController extends PageController
{
    use Configurable;

    /**
     * Process the search request by using the AppSearchQuerier service.
     *
     * @param HTTPRequest $request
     * @return array|false[]
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    public function index(HTTPRequest $request)
    {
        // quick check to see if a search has been triggered
        // if not, we can tell the template not to worry about the Results data
        if (!$request->getVar('search')) {
            return [
                'Results' => FALSE,
            ];
        }

        $searchText = (string) $request->getVar('search');
        $searchText = $this->sanitiseKeywords($searchText);
        $includeDocs = $request->getVar('includeDocs');

        // figure out where we're at if paginating
        // SS paginated lists start at 0 but AppSearch current page should start at 1
        $page = ($request->getVar('start'))
            ? (int)$request->getVar('start') + 1
            : 1;

        // elastic docs: https://www.elastic.co/guide/en/app-search/current/filters.html
        // are we including documents? if not, only include pages that have SiteTree record_base_class
        $filters = ($includeDocs === 'yes')
            ? []
            : ['record_base_class' => SiteTree::class];

        // elastic docs: https://www.elastic.co/guide/en/app-search/current/result-fields-highlights.html
        $resultsField = [
            'source_class'=> [
                'raw' => (object)[]
            ],
            'record_id'=> [
                'raw' => (object)[]
            ],
            'title'=> [
                'raw' => (object)[]
            ],
            'link'=> [
                'raw' => (object)[]
            ],
            'page_content' => [
                'snippet' => [
                    'size' => 300,
                    'fallback' => true
                ],
                'raw' => (object)[]
            ]
        ];

        // Add in the file fields if files are to be included
        if ($includeDocs) {
            $resultsField['file_type'] = [
                'raw' => (object)[]
            ];
            $resultsField['filename'] = [
                'raw' => (object)[]
            ];
            $resultsField['file_content'] = [
                'snippet' => [
                    'size' => 300,
                    'fallback' => true
                ],
                'raw' => (object)[]
            ];
        }

        try {
            $searchParams = [
                // pagination parameters
                'page' => [
                    'size' => $this->ResultsPerPage,
                    'current' => $page
                ],
                // filters
                'filters' => $filters,
                // result fields to fetch
                'result_fields' => $resultsField,
            ];

            // use the AppSearchQuerier service to do the search
            $searchResponse = Injector::inst()->get(AppSearchQuerier::class)->search(
                trim($searchText),
                $searchParams
            );
        } catch (\Exception $e) {
            return ['Results' => false, 'isSearch' => true];
        }

        if ($searchResponse && $searchResponse['results']) {
            $paginatedList = PaginatedList::create($this->parseResults($searchResponse['results']));

            if ($searchResponse['meta']) {
                $paginatedList = $paginatedList
                    ->setCurrentPage($searchResponse['meta']['page']['current']-1)
                    ->setTotalItems($searchResponse['meta']['page']['total_results'])
                    ->setLimitItems(false)
                    ->setPageStart(($searchResponse['meta']['page']['current'] * $searchResponse['meta']['page']['size']) -1)
                    ->setPageLength($searchResponse['meta']['page']['size']);
            }

            return [
                'Info' => AppSearchQuerier::parseInfo($searchResponse['meta']),
                'Results' => $paginatedList,
                'Search' => $searchText,
                'isSearch' => true,
            ];
        }

        // you probably got here because Elastic isn't responding properly
        return [
            'Info' => '',
            'Results' => false,
            'Search' => $searchText,
            'isSearch' => true,
        ];
    }

    /**
     * Format our file size for the template
     *
     * @param $size
     *
     * @return string|string[]
     */
    public function TidyFileSize($size)
    {
        $tidySize = str_replace(' ', '', $size);

        // The proper notation for kilobytes is "kB".
        $tidySize = str_ireplace('kb', 'kB', $tidySize);

        return $tidySize;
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

    /**
     * Sanitise search terms.
     *
     * @param string $terms
     * @return array|string
     */
    public function sanitiseKeywords(string $terms = '')
    {
        if (!empty($terms)) {
            // sanitise input
            $terms = preg_replace('#<script(.*?)>(.*?)</script>#is', '', $terms);
            $terms = Convert::raw2xml($terms);
        }

        return $terms;
    }

    /**
     * Takes the results array from AppSearch and turns it into an
     * ArrayList for use in the front-end template
     *
     * @param array $results AppSearch search response results array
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

            // get the DataObject
            $record = $className::get()->byId($id);
            if ($record && $record->canView()) {
                // get body, and truncate if it's too long (using highlighted version if available)
                $Body = isset($result['page_content']['snippet']) ? $result['page_content']['snippet'] : '';
                // replace it with the file_content snippet if this is a file
                if (isset($result['file_content']['snippet']) && $result['file_content']['snippet'] != '') {
                    $Body = $result['file_content']['snippet'];
                }

                if (strlen($Body) > 500) {
                    $Body = $this->truncateBody($Body);
                }

                $resultsList->push([
                    'Title' => isset($result['title']['raw']) ? $result['title']['raw'] : '',
                    'Body' => $Body,
                    'Link' => isset($result['link']['raw']) ? $result['link']['raw'] : '',
                    // This can be used to display any other object fields.
                    'Object' => $record,
                    // Could be a helpful check in the template
                    'isFile' => $record->Classname == File::class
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
        $keywordsField = TextField::create('search', 'Search keyword')
            ->addExtraClass('standard-input form-text st-default-search-input')
            ->setAttribute('size', '20')
            ->setName('search')
            ->setFieldHolderTemplate('Forms/Searchfield_holder');
        $keywordsField->setInputType('search');
        if ($this->KeywordsPlaceholderText) {
            $keywordsField->setAttribute('placeholder', $this->KeywordsPlaceholderText);
        }
        $fields->push($keywordsField);

        // 'include docs' toggle
        if ($this->config()->display_include_docs_checkbox) {
            $includeDocs = CheckboxField::create('includeDocs', 'Include documents (PDFs, spreadsheets)')
                ->setFieldHolderTemplate('Forms/Checkbox_holder');
            $fields->push($includeDocs);
        }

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
