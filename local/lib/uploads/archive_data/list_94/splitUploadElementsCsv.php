<?php

// php -f /home/bitrix/www/local/lib/uploads/archive_data/list_94/splitUploadElementsCsv.php > /dev/null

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

const SOURCE_FILENAME = 'list_94-7.csv';
const SOURCE_DIR = '/home/bitrix/www/upload/archive_data/list_94';
const DIR_CSV_PARTS = '/home/bitrix/www/upload/archive_data/list_94/parts';
const DIR_LOG_PARTS = '/home/bitrix/www/local/log/uploads/archive_data/list_94';
const PART_FILE_MASK = '/Part_';
const UPLOAD_SCRIPT_FILE = '/home/bitrix/www/local/lib/uploads/archive_data/list_94/uploadElementsCsv.php';
const CSV_FILE_HEADERS = [
    'P-P',
    'NOMER-OBRASCHENIYA-V-BITRIKS24-SED',
    'NASELENNIY-PUNKT',
    'ADRES',
    'DANNYYE-OBRATIVSHEGOSYA-LITSA',
    'SOKRASCHENNYYE-INITSIALY-POTREBITELYA',
    'DOGOVORA-ENERGOSNABZHENIYA-LITSEVOGO-SCHETA',
    'DATA-POSTUPLENIYA-V-UES',
    'SODERZHANIYE',
    'NE-OTOBRAZHAT-NA-KARTE',
    'NAIMENOVANIYE-SETEVOY-ORGANIZATSII',
    'DATA-POSTUPLENIYA-NA-ISPOLNENIYE-V-IS-ENERGOUCHYOT',
    'OBRASCHENIYE-V-SETEVUYU-ORGANIZATSIYU-O-SOBLYUDENII-GOST',
    'PRIKAZA-KOMISSII',
    'DATA-OTVETA-ZAYAVITELYU-O-SOZDANII-KOMISSII',
    'ISKHODYASCHIY-NOMER-PISMA-OOO-URALENERGOSBYT',
    'AKTA-OBSLEDOVANIYA',
    'DATA-AKTA-OBSLEDOVANIYA',
    'REZULTAT-OBSLEDOVANIYA',
    'FAKTICHESKAYA-MOSCHNOST-IZ-ZAMERA-OOO-URALENERGOSBYT',
    'NAMECHENNYYE-MEROPRIYATIYA-SOGLASNO-AKTU',
    'SROK-VYPOLNENIYA-MEROPRIYATIY',
    'OTMETKA-O-VYPOLNENII-MEROPRIYATIY',
    'DALNEYSHIYE-DEYSTVIYA-PRI-NEVYPOLNENII-MEROPRIYATIY-SO-UK-OBRASCHENIYE-V-PROKURATURU-SUD',
    'DANNYYE-PO-ZAGRUZKE-V-GIS-ZHKKH-INFORMATSII-DLYA-POTREBITELEY-KOM-USLUGI-PO-ELEKTROSNABZHENIYU',
    'OBRASCHENIYE-POTREBITELYA',
    'PROVEDENIYE-IZMERENIY-NACHALO',
    'PROVEDENIYE-IZMERENIY-OKONCHANIYE',
    'PRETENZIYA-V-SETEVUYU-ORGANIZATSIYU-NACHALO',
    'PRETENZIYA-V-SETEVUYU-ORGANIZATSIYU-OKONCHANIYE',
    'VYPOLNENIYE-MEROPRIYATIY',
    'KACHESTVO-SOOTVETSTVUYET-GOST',
    'OTDELENIYE',
    'KEM-SOZDAN',
    //'TREBUYET-VNIMANIYA',
    'KEM-IZMENEN',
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
if ($clearDirectoryResult === false) exit('Не удалось очистить директорию: ' . DIR_CSV_PARTS . ' от CSV-файлов.' . PHP_EOL);

$clearDirectoryResult = FileService::clearDirectoryByFileMask(DIR_LOG_PARTS, '/*.log');
if ($clearDirectoryResult === false) exit('Не удалось очистить директорию: ' . DIR_LOG_PARTS . ' от старых логов.' . PHP_EOL);

$csvFileService = new CsvFileService();
$srcFile = SOURCE_DIR . '/' . SOURCE_FILENAME;
$maskDestFile = DIR_CSV_PARTS . PART_FILE_MASK;

$partsCount = $csvFileService->splitCsvFileToParts($srcFile, $maskDestFile, true, 3);
if (!$partsCount) die('Error: can not split source files to parts. Check permissions' . PHP_EOL);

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