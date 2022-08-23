<?php
//
//namespace Pikselin\AppSearch\FileContent;
//
//use SilverStripe\Assets\File;
//
//class FileContent
//{
//    private $absPath;
//    private $fileContent;
//    private $filename;
//    private $fileType;
//
//    public function __construct($absFilePath)
//    {
//        $this->absPath = $absFilePath;
//        $this->fileContent = file_get_contents($absFilePath);
//        $this->filename = basename($absFilePath);
//        $this->fileType = File::get_file_type($absFilePath);
//    }
//
//    public function getAbsPath(): string
//    {
//        return $this->absPath;
//    }
//
//    public function getFilename(): string
//    {
//        return $this->filename;
//    }
//
//    public function getFileContent(): string
//    {
//        return $this->fileContent;
//    }
//
//    public function getFileType(): string
//    {
//        return $this->fileType;
//    }
//
//    public function parseFileContent($filePath)
//    {
//
//    }
//}
