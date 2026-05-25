<?php
namespace Local\Uploads\Ratings;

use Local\Integrations\Tools;

class RatingUploadService
{
    const CC_DIR_ROOT = '/home/bitrix/www';
    const CC_FILE_INTEGRATION_EXEC = self::CC_DIR_ROOT.'/local/lib/uploads/ratings/main.php';

    const CC_DIR_SOURCE = '/home/bitrix/intdb';
    const CC_DIR_MAIN = self::CC_DIR_ROOT.'/local/log/uploads/ratings';

    const CC_DIR_INTEGRATION_LOG = self::CC_DIR_MAIN.'/log';
    const CC_DIR_MAIN_DONE = self::CC_DIR_MAIN.'/done';
    const CC_DIR_MAIN_TMP_PARTS = self::CC_DIR_MAIN.'/tmp/parts';
    const CC_DIR_MAIN_TMP_LOGS = self::CC_DIR_MAIN.'/tmp/logs';

    const CC_FILE_CSV_KEYS = ['Месяц', 'ОСЭ', 'ЛС Абонента', 'Итоговый р.балл', 'ЛК', 'E-mail', 'Есть пок.', 'Пок. в ЛК', 'Опл. до 11', 'Опл. до 01', 'Опл. в ЛК', 'Эл. счета', 'Сегмент'];
    const CC_DEPARTMENTS =
        [
            '201',
            '202',
            '204',
            '205',
            '216',
        ];

    const CC_LOG_DATE_FORMAT = 'd-m-Y H:i:s';
    const CC_TMP_PARTS_FILE_MASK = '/Part_';
    const CC_TMP_PARTS_COUNT = 50;

    private static $sourceFileNames = [];


    public function __construct()
    {

    }

    public function execute()
    {
        echo 'Start to upload ratings: ' . Date(self::CC_LOG_DATE_FORMAT).PHP_EOL;

        $res = self::checkAndCreateNeededDirectories();
        if ($res === false) die('Error: can not create needed directories. Check permissions'.PHP_EOL);

        self::$sourceFileNames = self::createSourceFilesNames();
        $res = Tools\Files\FileService::checkPoolFilesExist(self::$sourceFileNames, self::CC_DIR_SOURCE);
        if ($res === false) die('Error: some source files not found. Check files'.PHP_EOL);

        $res = Tools\CsvFiles\CsvFileService::checkPoolCsvFilesEncode(self::$sourceFileNames, self::CC_DIR_SOURCE);
        if ($res === false) die('Error: some source files has bad encode. Check encoding'.PHP_EOL);

        $res = Tools\CsvFiles\CsvFileService::checkPoolCsvFileHeaders
            (self::$sourceFileNames, self::CC_DIR_SOURCE, [self::CC_FILE_CSV_KEYS], $unique = false);
        if ($res === false) die('Error: some csv headers of source files are bad. Check csv headers'.PHP_EOL);

        $res = Tools\Files\FileService::clearDirectoryByFileMask
            (self::CC_DIR_MAIN_TMP_PARTS, '/*.csv');
        if ($res === false) die('Error: can not clear temp csv parts directory. Check permissions'.PHP_EOL);

        $res = Tools\Files\FileService::clearDirectoryByFileMask
            (self::CC_DIR_MAIN_TMP_LOGS, '/*.log');
        if ($res === false) die('Error: can not clear temp logs directory. Check permissions'.PHP_EOL);
        echo 'All checks of source files and clear temp files are success'.PHP_EOL;

        $res = self::splitSourceFilesToParts($hasHeader = true);
        if ($res === false) die('Error: can not split source files to parts. Check permissions'.PHP_EOL);
        $partFiles = $res;
        echo 'Source files successfully split to '.count($partFiles).' parts'.PHP_EOL;

        $execFile = self::CC_FILE_INTEGRATION_EXEC;
        $lastPartNumber = count($partFiles);
        foreach ($partFiles as $key => $partFile) {
            $part = $key+1;
            $logFile = self::CC_DIR_MAIN_TMP_LOGS.self::CC_TMP_PARTS_FILE_MASK.$part.'.log';

            $isLastPart = ($part === $lastPartNumber);
            if ($isLastPart) {
                exec("php $execFile $partFile > $logFile");
            } else {
                exec("php $execFile $partFile > $logFile &");
            }
        }
        echo 'Processing of all parts successfully complited'.PHP_EOL;

        $res = Tools\Files\FileService::movePoolFiles(self::$sourceFileNames, self::CC_DIR_SOURCE, self::CC_DIR_MAIN_DONE);
        if ($res === false) die('Error: can not move some source files. Check permissions'.PHP_EOL);

        echo 'Source files successfully moved to tmp/done directory'.PHP_EOL;
        echo 'End to upload ratings: ' . Date(self::CC_LOG_DATE_FORMAT).PHP_EOL;
    }

    private static function checkAndCreateNeededDirectories()
    {
        $arDirectory = [];
        $arDirectory[] = self::CC_DIR_INTEGRATION_LOG;
        $arDirectory[] = self::CC_DIR_MAIN_DONE;
        $arDirectory[] = self::CC_DIR_MAIN_TMP_PARTS;
        $arDirectory[] = self::CC_DIR_MAIN_TMP_LOGS;

        $res = Tools\Files\FileService::createDirectoryPool($arDirectory);
        return $res;
    }

    private static function createSourceFilesNames()
    {
        $fileNameBase = '/RatingExport - ';
        $fileNameAdd = ' - ';
        $fileExtention = '.csv';

        $date = new \DateTime();
        $monthOffset = 1;
        $interval = 'P' . $monthOffset . 'M';
        $date->sub(new \DateInterval($interval));
        $fileNameDateFormat = $date->format('Y.m');

        $arFiles = [];
        foreach (self::CC_DEPARTMENTS as $department) {
            $arFiles[] = $fileNameBase . $fileNameDateFormat . $fileNameAdd . $department . $fileExtention;
        }
        return $arFiles;
    }

    private static function splitSourceFilesToParts($hasHeader = false)
    {
        $res = Tools\Files\FileService::getPoolFilesTotalSize(self::$sourceFileNames, self::CC_DIR_SOURCE);
        if ($res === false) {
            echo 'Error: can not get total size of source files. Check permissions'.PHP_EOL;
            return false;
        }

        $totalSourceFilesSize = $res;
        echo 'Total size of source files: '.$totalSourceFilesSize.PHP_EOL;

        $partFiles = [];
        $partCount = 1;
        $currentPartFile = '';
        foreach (self::$sourceFileNames as $file)
        {
            $sourceFile = self::CC_DIR_SOURCE.$file;
            if (!file_exists($sourceFile)) {
                echo 'Error: source file is not exist: '.$sourceFile.PHP_EOL;
                return false;
            }
            clearstatcache();
            $sourceFileSize = filesize($sourceFile);

            $sourceFileParts = round(($sourceFileSize / $totalSourceFilesSize) * self::CC_TMP_PARTS_COUNT);
            $sourceFilePartSize = round($sourceFileSize / $sourceFileParts);

            echo PHP_EOL."file: $sourceFile".PHP_EOL;
            echo "size: $sourceFileSize  parts: $sourceFileParts  part size: $sourceFilePartSize".PHP_EOL.PHP_EOL;

            $fhSourceFile = fopen($sourceFile, 'r');
            if (!$fhSourceFile) {
                echo 'Error: can not open source file to read: '.$sourceFile.PHP_EOL;
                return false;
            }

            $i = 1;
            while (($line = fgets($fhSourceFile)) !== false)
            {
                if ($i === 1 && $hasHeader) {
                    $i++;
                    continue;
                }

                $currentPartFile = self::CC_DIR_MAIN_TMP_PARTS.self::CC_TMP_PARTS_FILE_MASK.$partCount.'.csv';
                $fhPartFile = fopen($currentPartFile, 'a');
                if (!$fhPartFile) {
                    echo 'Error: can not open parts file to write: '.$currentPartFile.PHP_EOL;
                    return false;
                }

                $res = fwrite($fhPartFile, $line);
                fclose($fhPartFile);
                if (!$res) {
                    echo 'Error: can not write to parts file: '.$currentPartFile.PHP_EOL;
                    return false;
                }

                clearstatcache();
                $currentPartFileSize = filesize($currentPartFile);
                if ($currentPartFileSize > ($sourceFilePartSize + 10)) {    // All parts of source file without the last
                    $partFiles[] = $currentPartFile;
                    $partCount++;
                }
            }
            fclose($fhSourceFile);
            $partFiles[] = $currentPartFile;        // The last part of each source files
            $partCount++;
        }
        return $partFiles;
    }
}
