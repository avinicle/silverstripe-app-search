<?php

namespace Pikselin\Swiftype\PageTypes;

use Elastic\SiteSearch\Client\ClientBuilder;
use Page;
use PageController;
use SilverStripe\Assets\File;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormAction;
use SilverStripe\Forms\TextField;
use SilverStripe\ORM\ArrayList;
use SilverStripe\ORM\FieldType\DBText;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\View\ArrayData;

class SearchPageController extends PageController
{
    private const RESULTS_PER_PAGE = 10;

    public function index(HTTPRequest $request)
    {
        // quick check to see if a search has been triggered
        // if not, we can tell the template not to worry about the Results data
        if (!$request->getVar('search')) {
            return [
                'Results' => FALSE,
            ];
        }

        $Results = ArrayList::create();

        // get our key (and sanity check)
        $SiteConfig = SiteConfig::current_site_config();
        $apiKey = $SiteConfig->SwiftypeAPIKey;
        if (empty($apiKey)) {
            return [
                'isSearch' => TRUE,
                'Results' => $Results,
            ];
        }

        // create the client and get our engine
        $clientBuilder = ClientBuilder::create($apiKey);
        $client = $clientBuilder->build();
        $engineName = $SiteConfig->SwiftypeEngineSlug;

        // figure out where we're at if paginating
        $page = ($request->getVar('page'))
            ? $request->getVar('page')
            : 1;

        // are we including documents? if not, only include pages that have a last_updated metatag
        $includeDocs = ($request->getVar('includeDocs') === 'yes')
            ? []
            : ['page' => ['last_updated' => ['type' => 'range', 'from' => '2000-01-01']]];

        try {
            $searchParams = [
                'per_page' => self::RESULTS_PER_PAGE,
                'page' => $page,
                'filters' => $includeDocs
            ];

            $searchResponse = $client->search(
                $engineName,
                trim($request->getVar('search')),
                $searchParams
            );

        } catch (\Exception $e) {
            return ['Results' => $Results, 'isSearch' => TRUE];
        }

        if ($searchResponse['info']['page']['total_result_count'] < 1) {
            return ['Results' => $Results, 'isSearch' => TRUE];
        }

        $search = $request->getVar('search');

        return [
            'Info' => $this->parseInfo($searchResponse['info']['page']),
            'Results' => $this->parseResults($searchResponse['records']['page']),
            'Search' => $search,
            'isSearch' => TRUE,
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
    public function parseInfo($Pages, $link = FALSE, $params = FALSE)
    {
        // get the basic info from the Swiftype info array
        $total = $Pages['total_result_count'];
        $total_pages = $Pages['num_pages'];
        $current_page = $Pages['current_page'];
        $per_page = $Pages['per_page'];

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

        if (!$link) {
            $link = $this->Link();
        }

        if (!$params) {
            $params = $this->requestParams;
        }

        $pagination = $this->generatePagination($total_pages, $current_page, $link, $params);

        // send it back as a nice data array for use in the front-end
        return ArrayData::create([
            'Total' => $total,
            'CurrentPage' => $current_page,
            'ShowingFrom' => $showing_from,
            'ShowingTo' => $showing_to,
            'Pagination' => $pagination,
        ]);
    }

    /**
     * Creates our pagination arraylist for search results
     *
     * @param $total_pages
     * @param $current_page
     *
     * @return false|\SilverStripe\ORM\ArrayList
     */
    public function generatePagination($total_pages, $current_page, $link, $params)
    {
        // create pagination records if we've got more than one page
        if ($total_pages > 1) {
            $arrPages = [];

            if ($current_page > 1) {
                $arrPages[] = $this->addPaginationArrow('left', $current_page - 1, $link, $params);
            }

            for ($intPage = 1; $intPage <= $total_pages; $intPage++) {
                $params['page'] = $intPage;
                $arrPages[] = [
                    'PageNumber' => $intPage,
                    'Active' => ($intPage === $current_page),
                    'Class' => ($intPage === $current_page) ? 'active' : '',
                    'Link' => $link . '?' . http_build_query($params),
                    'Icon' => FALSE,
                    'Label' => 'View page ' . $intPage . ' of results',
                ];
            }

            if ($total_pages > 2 && $current_page < $total_pages) {
                $arrPages[] = $this->addPaginationArrow('right', $current_page + 1, $link, $params);
            }

            // truncate pagination if we've got too many results
            if ($total_pages > 7) {
                $arrPages = $this->truncatePagination($arrPages, $total_pages, $current_page);
            }

            return ArrayList::create($arrPages);
        }
        return FALSE;
    }

    public function truncatePagination($arrPages, $total_pages, $current_page)
    {
        // add first page if we're on the first page and set our index accordingly
        if ($current_page === 1) {
            $tidyArrPages = [$arrPages[0]];
            $startAt = 1;
        } // if we're not on page one, add the first page and back arrow, and start at page two
        else {
            $tidyArrPages = [$arrPages[0], $arrPages[1]];
            $startAt = 2;
        }

        // we want two pages either way from our current page
        // so take two off our current page to figure out where to start from
        // if that gets us to less than 1, step forward until we get to page 2
        $rangeStart = $current_page - 2;
        while ($rangeStart < ($startAt - 1)) {
            $rangeStart++;
        }

        // or if we're at the end, make sure we step the range back so we get a solid
        // block of five pages, regardless of position
        if ($rangeStart + 4 > $total_pages) {
            while ($rangeStart + 4 > $total_pages) {
                $rangeStart--;
            }
        }

        // flags to let us know if we've added our 'skip' items
        $preStep = FALSE;
        $postStep = FALSE;
        $inActiveStep = ['Active' => FALSE, 'Class' => 'disabled'];

        // loop over pages, seeing if we want to include them.
        for ($i = $startAt; $i < $total_pages; $i++) {

            // are we in our range of five?
            if ($i >= $rangeStart && $i < $rangeStart + 5) {
                $tidyArrPages[] = $arrPages[$i];
            } // if we're outside the range to the left, add a [...] if we haven't already
            elseif ($i < $rangeStart && !$preStep) {
                $preStep = TRUE;
                $tidyArrPages[] = $inActiveStep;
            } // as above, but outside range to the right...
            elseif ($i > $rangeStart && !$postStep) {
                $postStep = TRUE;
                $tidyArrPages[] = $inActiveStep;
            }
        }

        // if we're on the last page, the final array value is the final page
        if ($current_page === $total_pages) {
            $tidyArrPages[] = $arrPages[count($arrPages) - 1];
        } // otherwise we need to add highest page and the next arrow
        else {
            $tidyArrPages[] = $arrPages[count($arrPages) - 2];
            $tidyArrPages[] = $arrPages[count($arrPages) - 1];
        }

        return $tidyArrPages;
    }

    public function addPaginationArrow($direction, $pageNumber, $link, $params)
    {
        $params['page'] = $pageNumber;
        return [
            'PageNumber' => FALSE,
            'Active' => FALSE,
            'Class' => ($direction === 'left') ? 'prev' : 'next',
            'Icon' => 'chevron-' . $direction,
            'Link' => $link . '?' . http_build_query($params),
            'Label' => 'View page ' . ($direction === 'left' ? 'previous' : 'next') . ' page of results',
        ];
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
    public function parseResults($Pages)
    {
        $Results = ArrayList::create();
        foreach ($Pages as $Page) {

            // get body, and truncate if it's too long (using highlighted version if available)
            $Body = $this->checkForHighlight($Page, 'body');
            if (strlen($Body) > 500) {
                $Body = $this->truncateBody($Body);
            }

            // get local URL so every link isn't an external link
            if (isset($Page['ID'])) {
                $localPage = Page::get_by_id($Page['ID']);
                $Link = (!empty($localPage->ID))
                    ? $this->getLanguageLink($Page, $localPage)
                    : $Page['url']; // fall back to this, probably because we're testing on a different database from the site the engine is pointed at and the page doesn't exist locally
            } else {
                $Link = $Page['url']; // we use the full URL if it's a document
            }

            $Results->push([
                'Title' => $Page['title'],
                'Body' => $Body,
                'Link' => $Link,
                'Score' => $Page['_score'],
                'File' => $this->parseFile($Page['url']),
                'UpdatedAtShort' => date('d M Y', strtotime($Page['updated_at'])),
                'UpdatedAtLong' => date('d F Y', strtotime($Page['updated_at'])),
                'Type' => isset($Page['_type']) ? $Page['_type'] : FALSE,
            ]);
        }
        return $Results;

    }

    /**
     * Creates the link to the appropriate version of a page depending on which version AppSearch has pulled back
     * This is based on the fact that AppSearch indexes te reo versions of the page with ?lang=mi in the URL, so we
     * can set that if we find it. We don't want to auto-switch to te reo from english or vice versa if we've set
     * our language cookie, so we also set the isSearch value to tell the code not to auto-switch
     *
     * @param $Page
     * @param $localPage
     * @return string
     */
    public function getLanguageLink($Page, $localPage)
    {
        $link = Page::singleton()->getCleanPageLink($localPage);
        $vars = Controller::curr()->getRequest()->getVars();
        $vars['isSearch'] = 1;
        $vars['lang'] = (strpos(strtolower($Page['url']), '?lang=mi') > 0)
            ? 'mi'
            : 'en-NZ';
        return $link . '?' . http_build_query($vars);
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
     * Checks field to see if there's a highlight equivalent
     * and replaces former with latter if there is one
     * (This so we can add highlighting to <em> tags in various fields)
     *
     * @param $Page
     * @param $Field
     *
     * @return mixed
     */
    public function checkForHighlight($Page, $Field)
    {
        if (!empty($Page['highlight'][$Field])) {
            return $Page['highlight'][$Field];
        }
        return $Page[$Field];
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

    /**
     * Don't need to add this page-type to the AppSearch search index
     *
     * @return false
     */
    public function NoIndex()
    {
        return TRUE;
    }
}
