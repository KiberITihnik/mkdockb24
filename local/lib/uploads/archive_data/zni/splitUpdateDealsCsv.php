<?php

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

const SOURCE_FILENAME = 'zni_22112024.csv';
const SOURCE_DIR = '/home/bitrix/www/upload/archive_data/zni';
const DIR_CSV_PARTS = '/home/bitrix/www/upload/archive_data/zni/parts';
const DIR_LOG_PARTS = '/home/bitrix/www/local/log/uploads/archive_data/zni';
const PART_FILE_MASK = '/Part_';
const UPLOAD_SCRIPT_FILE = '/home/bitrix/www/local/lib/uploads/archive_data/zni/updateDealsCsv.php';
const CSV_FILE_HEADERS = [
    'ID',
    'NAZVANIYE-OBRASCHENIYA',
    'TIP',
    'DATA-SOZDANIYA',
    'DATA-NACHALA-RABOT',
    'DATA-REALIZATSII-ZNI',
    'DATA-PRIYEMKI-RABOT',
    'STADIYA-OBRASCHENIYA',
    'SROCHNOST-ZAYAVKI',
    'SROK-ISPOLNENIYA',
    'OBOSNOVANIYE-SROCHNOSTI',
    'TIPY-DOKUMENTA-ZNI',
    'NAZVANIYE-DOKUMENTA-ZNI',
    'INITSIATOR-ZNI',
    'PODRAZDELENIYE-INITSIATORA',
    'SOKRASCHENIYE-TRUDOZATRAT',
    'VEROYATNOST-NASTUPLENIYA-RISKA',
    'VEROYATNOST-POLUCHIT-SHTRAF',
    'PROCHIYE-RISKI',
    'NEOBKHODIMO-TZ',
    'FAKTICHESKIYE-TRUDOZATRATY-NA-PREDVARITELNUYU-OTSENKU-CHEL-CHAS',
    'PLANOVYYE-TRUDOZATRATY-NA-REALIZATSIYU-ZNI-SVOIMI-SILAMI-CHEL-CHAS',
    'NEOBKHODIMOST-PRIVLECHENIYA-KONTRAGENTOV',
    'SREDNYAYA-STAVKA-KONTRAGENTA',
    'NEOBKHODIMO-PRIVLEKAT-ARKHITEKTORA-IT-SISTEM',
    'ITOGOVAYA-PLANOVAYA-STOIMOST-V-RUB-KONTRAGENT',
    'REALIZATSIYA-S-POMOSCHYU-ROBOTIZATSII',
    'RESHENIYE-PO-REALIZATSII-ZNI',
    'SOKRASCHENIYE-TRUDOZATRAT-PO-RASCHETAM-HR-OTDELA',
    'PLANOVIY-VYSVOBODIVSHIYSYA-FOT',
    'VYGODA-PO-RASCHETAM-EKONOMISTOV',
    'DOPOLNITELNAYA-INFORMATSIYA-K-RASCHETAM-VYGODY',
    'MATEMATICHESKOYE-OZHIDANIYE-SHTRAFA-RUB',
    'PROGNOZNYYE-ZATRATY-NA-REALIZATSIYU-PO-ITOGAM-NAPISANIYA-TZ',
    'NEOBKHODIMO-PRIVLEKAT-PODRYADCHIKA',
    'RESHENIYE-PK-TEKST',
    'FAKTICHESKIY-VYSVOBODIVSHIYSYA-FOT',
    'UKAZANIYE-FAKTICHESKOY-SUMMY-MINIMIZIROVANNYKH-RISKOV',
    'FAKTICHESKIYE-TRUDOZATRATY-NA-REALIZATSIYU-ZNI',
    'FAKTICHESKAYA-STOIMOST-RABOT-PODRYADCHIKA',
    'FAKTICHESKIYE-TRUDOZATRATY-NA-RAZRABOTKU-TZ',
    'OTVETSTVENNIY',
    'SOKHRANENIYE-TRUDOZATRAT',
    'ETO-VAZHNOYE-ZNI',
    'DATA-IZMENENIYA-STADII',
    'PLANOVAYA-DATA-ISPOLNENIYA',
    'PLANIRUYEMAYA-DATA-OKONCHANIYA-RABOT-PO-ZNI',
    'EK-YA-DENEG-PO-RASCHETAM-INITSIATORA-ZNI-RUB-MES',
    'RISK-V-DENEZHNOM-VYRAZHENII-RUB-MES',
    'SUMMA-SHTRAFA-RUB-ZA-MESYATS',
    'PLAN-TRUD-TY-NA-TZ-VKLYUCHAYA-FAKT-NA-PREDV-OTSENKU-CHEL-CHAS',
    'PLAN-DOP-ZATRATY-NEOBKHODIMYYE-DLYA-REALIZATSII-ZNI-RUB',
    'PLANOVAYA-STOIMOST-RABOT-PODRYADCHIKA-RUB',
    'SOVOKUPNYYE-PLANOVYYE-ZATRATY-RUB',
    'PLAN-TRUD-TY-NA-REAL-YU-ZNI-S-POMOSCHYU-ROBOTIZATSII-CHEL-CHAS',
    'PLAN-DOP-ZATRATY-NEOBKH-E-DLYA-REAL-ZNI-S-POM-ROBOT-RUB-MES',
    'KRATK-OPISANIYE-OSOBENNOSTEY-REAL-TSII-ZNI-S-POMOSCHYU-ROBOTIZATSII',
    'FAKTICHESKAYA-VYGODA-RUB-ZA-MESYATS',
    'FAKT-SOKRASCHENIYA-TRUDOZATRAT-CHEL-CHAS-ZA-MESYATS',
    'UKAZANIYE-FAKT-SUMMY-MINIMIZIROVANNYKH-SHTRAFOV-RUB-MES',
    'FAKT-DOP-ZATRATY-NEOBKH-E-DLYA-REALIZATSII-ZNI',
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
if ($clearDirectoryResult === false) exit('Не удалось очистить директорию: /home/bitrix/www/local/log/uploads/archive_data от старых логов.' . PHP_EOL);

$csvFileService = new CsvFileService();
$srcFile = SOURCE_DIR . '/' . SOURCE_FILENAME;
$maskDestFile = DIR_CSV_PARTS . PART_FILE_MASK;

$partsCount = $csvFileService->splitCsvFileToParts($srcFile, $maskDestFile, true, 1);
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