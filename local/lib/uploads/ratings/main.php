<?php
use Bitrix\Main\Loader;
use Local\Integrations\Tools;

ini_set('max_execution_time', '0');
ini_set('memory_limit', '-1');

define("NOT_CHECK_PERMISSIONS", true);

define("NO_KEEP_STATISTIC", true);
define('STOP_STATISTICS', true);

define('NO_AGENT_CHECK', true);
define('NO_AGENT_STATISTIC', true);

define('PUBLIC_AJAX_MODE', true);
define('DisableEventsCheck', true);

const AR_HEADERS = ['MONTH', 'DIVISION', 'ACCOUNT', 'RATE', 'LK', 'EMAIL', 'HAS_DATA', 'LK_DATA', 'PAY_TO_11', 'PAY_TO_01', 'LK_PAY', 'EE_COUNT', 'SEGMENT'];

const DB_UTS_COMPANY = 'b_uts_crm_company';
const DB_UTS_COMPANY_ID_KEY = 'VALUE_ID';
const UF_COMPANY_ACCOUNT = 'UF_CRM_1613818666735';

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');


while (ob_get_level()) {
    ob_end_flush();
}
ob_start();

if (!Loader::includeModule('crm')) die('Can not include CRM module'.PHP_EOL);

$sourceFile = htmlspecialchars($argv[1]);
echo 'Start time: '.Date('d-m-Y H:i:s').PHP_EOL;
echo 'Work with file: '.PHP_EOL.$sourceFile.PHP_EOL;

global $DB;
$csvFileService = new Tools\CsvFiles\CsvFileService();

$totalCount = 0;
foreach ($csvFileService->readCsvFileYield($sourceFile) as $row) {
    if ($row === false) continue;
    $totalCount++;
    //if ($totalCount > 10) break;

    $clearRow = $csvFileService::clearBadCharsInArray($row);
    $arData = array_combine(AR_HEADERS, $clearRow);

    if ($arData === false) {
        echo 'Invalidate CSV string! Error in line №'.$totalCount.PHP_EOL;
        continue;
    }

    $isShortAccount = (mb_strlen($arData['ACCOUNT']) < 10);
    if ($isShortAccount) {
        $arData['ACCOUNT'] = str_pad($arData['ACCOUNT'], 10, '0', STR_PAD_LEFT);
    }
    $account = $arData['ACCOUNT'];

    // ------------------------------------------
    $query = 'SELECT '.DB_UTS_COMPANY_ID_KEY.' FROM '.DB_UTS_COMPANY.' WHERE '.UF_COMPANY_ACCOUNT."='$account'";
    $companyID = $DB->Query($query)->Fetch()[DB_UTS_COMPANY_ID_KEY];

    if ($companyID === null) {
        echo 'Error, not found Company with account №'.$account.PHP_EOL;
        continue;
    }

    $fields = Array(
        'UF_CRM_1629717898'    => $arData['RATE'].'/100',       // Итоговый рейтинг, балл (столбец D - 3)  37/100
        'UF_CRM_1629718584095' => ($arData['LK'] == 0 ? '0/5' : '5/5'), //Регистрация в ЛК, балл (столбец Е - 4)  0/5 либо 5/5
        'UF_CRM_1629719748959' => ($arData['EMAIL'] == 0 ? '0/5' : '5/5'), //Подтвержденный e-mail, балл (столбец F - 5) 0/5 либо 5/5
        'UF_CRM_1629720570337' => $arData['HAS_DATA'].'/6',     //Наличие переданных показаний по 25 число 23:59:59, балл (столбец G - 6) 5/6
        'UF_CRM_1629723731940' => $arData['LK_DATA'].'/6',      //Наличие переданных показаний через ЛК, балл (столбец H - 7)  3/6
        'UF_CRM_1629742063706' => $arData['PAY_TO_11'].'/18',   //Полная оплата по 10 число 23:59:59, балл (столбец I - 8) 5/18
        'UF_CRM_1629809321689' => $arData['PAY_TO_01'].'/18',   //Полный аванс до конца расчетного месяца, балл (столбец J - 9) 5/18
        'UF_CRM_1629810627314' => $arData['LK_PAY'].'/12',      //Полная оплата по 10 число 23:59:59 через ЛК, балл (столбец K - 10) 5/12
        'UF_CRM_1629870870109' => $arData['EE_COUNT'].'/30',    //Отказ от бумажной квитанции, балл (столбец L - 11) 5/30
        'UF_CRM_1629717377021' => $arData['SEGMENT'],           // Наименование рейтинга (столбец M - 12)
    );

    foreach ($fields as $key => $value) {
        $fields[$key] = "'".$value."'";
    }
    unset($value);

    $DB->StartTransaction();
    $res = $DB->Update(DB_UTS_COMPANY, $fields, 'WHERE '.DB_UTS_COMPANY_ID_KEY.'='."'$companyID'");
    $DB->Commit();
    // -----------------------------------------------

    if (!$res) {
        echo 'Error, can not update fields of Company with ID='.$companyID.PHP_EOL;
        continue;
    }
}

echo 'Total account updates: '.$totalCount.PHP_EOL;
echo 'End time: '.Date('d-m-Y H:i:s').PHP_EOL;

ob_end_flush();

