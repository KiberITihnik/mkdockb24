<?php

// 00 02 01 03 * /usr/bin/php -f /home/bitrix/www/local/lib/uploads/archive_data/general/splitUploadDealsCsv.php > /dev/null

$_SERVER["DOCUMENT_ROOT"] = "/home/bitrix/www";
$DOCUMENT_ROOT = $_SERVER["DOCUMENT_ROOT"];

const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = "Y";
const NOT_CHECK_PERMISSIONS = true;
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;
const NO_AGENT_CHECK = true;

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

@set_time_limit(0);
@ignore_user_abort(true);

use Local\Integrations\Tools\CsvFiles\CsvFileService;
use Local\Integrations\Tools\Files\FileService;

const SOURCE_FILENAME = 'vygruzka-dekabr-24.csv';
const SOURCE_DIR = '/home/bitrix/www/upload/archive_data/general';
const DIR_CSV_PARTS = '/home/bitrix/www/upload/archive_data/general/parts';

const DIR_LOG_PARTS = '/home/bitrix/www/local/log/uploads/archive_data/general';
const PART_FILE_MASK = '/Part_';
const UPLOAD_SCRIPT_FILE = '/home/bitrix/www/local/lib/uploads/archive_data/general/uploadDealsCsv.php';
const CSV_FILE_HEADERS = [
    'DATA-OBRASCHENIYA-POTREBITELEM',
    'NOMER-OBRASCHENIYA',
    'DATA-POSTANOVKI-ZADACHI-V-BEKOFIS',
    'ISTOCHNIK-OBRASCHENIYA',
    'LITSEVOY-SCHYOT',
    'OBYEKT-ELS',
    'ADRES',
    'GRUPPA-TEM',
    'TEMA-OBRASCHENIYA',
    'REGISTRATOR-OTVETSTVENNIY',
    'KOD-USLUGI',
    'TELEFON-KLIYENTA',
    'POVTORNOYE-OBRASCHENIYE',
    'EMAIL-KLIYENTA',
    'E-MAIL-KLIYENTA-S-IP',
    'TIP-OPERATORA',
    'NOMER-OBRASCHENIYA-V-AVELANA',
    'DOPOLNITELNYYE-TEMY-OBRASCHENIY',
    'OTVET-OPERATORA',
    'OPISANIYE-ZADACHI-DLYA-BEKOFISA'
];

if (!is_dir(DIR_CSV_PARTS)) {
    if (!mkdir(DIR_CSV_PARTS, 0755, true)) {
        exit('Ошибка! Не удалось создать папку для частей загрузочного файла.');
    }
}
if (!is_dir(DIR_LOG_PARTS)) {
    if (!mkdir(DIR_LOG_PARTS, 0755, true)) {
        exit('Ошибка! Не удалось создать папку для записи лога.');
    }
}

$clearDirectoryResult = FileService::clearDirectoryByFileMask(DIR_CSV_PARTS, '/*.csv');
if ($clearDirectoryResult === false) exit('Не удалось очистить директорию [' . DIR_CSV_PARTS . '] от CSV-файлов.' . PHP_EOL);

$clearDirectoryResult = FileService::clearDirectoryByFileMask(DIR_LOG_PARTS, '/*.log');
if ($clearDirectoryResult === false) exit('Не удалось очистить директорию [' . DIR_LOG_PARTS . '] от логов.' . PHP_EOL);

$csvFileService = new CsvFileService();
$srcFile = SOURCE_DIR . '/' . SOURCE_FILENAME;
$maskDestFile = DIR_CSV_PARTS . PART_FILE_MASK;

$partsCount = $csvFileService->splitCsvFileToParts($srcFile, $maskDestFile, true, 4);
if (!$partsCount) die('Error: can not split source files to parts. Check permissions'.PHP_EOL);

for ($i = 1; $i <= $partsCount; $i++) {
    $configSet['PART_FILE'] = DIR_CSV_PARTS . PART_FILE_MASK . $i . '.csv';
    $configSet['CSV_FILE_HEADERS'] = CSV_FILE_HEADERS;
    $config = base64_encode(json_encode($configSet));

    $logFile  = DIR_LOG_PARTS . PART_FILE_MASK . $i . '.log';

    if ($i === $partsCount) {
        exec("php " . UPLOAD_SCRIPT_FILE . " $config > $logFile");
    } else {
        exec("php " . UPLOAD_SCRIPT_FILE . " $config > $logFile &");
    }
}

\CMain::FinalActions();