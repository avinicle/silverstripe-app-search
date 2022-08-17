<?php

namespace Pikselin\AppSearch\Services;

use Aspera\Spreadsheet\XLSX\Reader;
use PhpOffice\PhpWord\IOFactory;
use SilverStripe\Assets\File;
use SilverStripe\Control\Director;
use SilverStripe\Core\Manifest\ModuleResourceLoader;
use SilverStripe\Core\Path;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;

/**
 * Get the parsed contents of the file, ready to be indexed.
 * Currently, only supports these types:
 * - PDF
 * - Word
 * - Excel
 */
class FileParser
{
    /**
     * Get the parsed contents of the file, ready to be indexed.
     *
     * @param File $file
     * @return string
     * @throws \Exception
     */
    public function getFileContent(File $file): string
    {
        if ($file->exists()) {
            if ($this->isPDF($file)) {
                return $this->getPDFContent($file);
            } elseif ($this->isXLSX($file)) {
                return $this->getXLSXContent($file);
            } elseif ($this->isWord($file)) {
                // note, we can't index older .doc style content, hopefully this isn't an issue!
                return $this->getWordContent($file);
            }
        }

        return '';
    }

    /**
     * Check to see if file is a PDF.
     *
     * @param $file
     * @return bool
     */
    public function isPDF(File $file): bool
    {
        return $file->getExtension() === 'pdf';
    }

    /**
     * Check to see if file is an Excel file.
     *
     * @param File $file
     * @return bool
     */
    public function isXLSX(File $file):  bool
    {
        return $file->getExtension() === 'xls' || $file->getExtension() === 'xlsx';
    }

    /**
     * Check to see if the file is a Word doc
     *
     * @param File $file
     * @param $docxOnly
     * @return bool
     */
    public function isWord(File $file, $docxOnly = false): bool
    {
        if ($docxOnly) {
            return $file->getExtension() === 'docx';
        }

        return $file->getExtension() === 'docx' || $file->getExtension() === 'doc';
    }

    /**
     * PDF content in a string, ready to be indexed into AppSearch.
     *
     * @param File $file
     * @return string
     * @throws \Exception
     */
    public function getPDFContent(File $file): string
    {
        // create a custom config and ignore images (saves on memory)
        $config = new Config();
        $config->setRetainImageContent(false);

        // initiate the parser and load the PDF
        $parser = new Parser([], $config);

        // Determine tha full path to th file. This functions runs as a job so "$file->getURL()" doesn't work.
        $path = Path::join(Director::publicFolder(), $file->getURL());

        // parse PDF content
        $pdf = $parser->parseFile($path);

        // return filename and content of the PDF
        return $this->tidyFileContent($pdf->getText());
    }

    /**
     * Reads content of attached word document for search indexing.
     *
     * @param File $file
     * @return string
     */
    private function getWordContent(File $file): string
    {
        $FileContent = '';

        // not 100% sure about what certain docs will do, so don't write warnings/errors to the screen
        // that might get inadvertently indexed
        error_reporting(0);

        try {
            // Determine tha full path to th file. This functions runs as a job so "$file->getURL()" doesn't work.
            $path = Path::join(Director::publicFolder(), $file->getURL());

            $phpWord = IOFactory::load($path);
            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    if (method_exists($element, 'getElements')) {
                        foreach ($element->getElements() as $childElement) {
                            if (method_exists($childElement, 'getText')) {
                                $FileContent .= $childElement->getText() . ' ';
                            } else if (method_exists($childElement, 'getContent')) {
                                $FileContent .= $childElement->getContent() . ' ';
                            }
                        }
                    } else if (method_exists($element, 'getText')) {
                        if (is_string($element->getText())) {
                            $FileContent .= $element->getText() . ' ';
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            return '';
        }

        return $this->tidyFileContent($FileContent);
    }

    /**
     * Creates separate tables for each sheet of an attached spreadsheet
     * Uses the AsperaGmbH/xlsx-reader library: https://github.com/AsperaGmbH/xlsx-reader
     *
     * @param File $file
     * @return string
     * @throws Exception
     */
    private function getXLSXContent(File $file): string
    {
        // initiate the reader and open the file
        try {
            // Determine tha full path to th file. This functions runs as a job so "$file->getURL()" doesn't work.
            $path = Path::join(Director::publicFolder(), $file->getURL());

            $reader = new Reader();
            $reader->open($path);
            $sheets = $reader->getSheets();

            // start with an empty content string
            $FileContent = '';

            // loop over each sheet in the spreadsheet
            foreach ($sheets as $index => $sheet_data) {

                // give each sheet a title for use in the HTML, and open the table.
                $reader->changeSheet($index);
                $FileContent .= '<h2>' . $sheet_data->getName() . '</h2><table>';

                // read each row and each cell, adding as table rows/cells
                foreach ($reader as $row) {
                    $arrRow = [];
                    foreach ($row as $cell) {
                        $arrRow[] = trim($cell);
                    }

                    // don't add a row if it's completely empty
                    if (!empty(implode('', $arrRow))) {
                        $FileContent .= '<tr><td>' . implode(' </td><td>', $arrRow) . '</td></tr>';
                    }
                }
                $FileContent .= '</table>';
            }

            return $this->tidyFileContent($FileContent);

        } catch (\Exception $e) {
            return '';
        }
    }

    /**
     * Strips all non alphanumeric characters from our string (and leaves spaces alone).
     * This is useful for word and pdf docs that can contain weird characters
     * that get rendered incorrectly in our search results.
     *
     * @param $strContent
     * @return string
     */
    private function tidyFileContent($strContent): string
    {
        return preg_replace('/[^a-z\d ]/i', '', $strContent);
    }
}
