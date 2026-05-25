<?php
/**
 * Replace with your document root path
 * @var string
 */
$_SERVER["DOCUMENT_ROOT"] = "/home/bitrix/www";
$DOCUMENT_ROOT = $_SERVER["DOCUMENT_ROOT"];

define("NO_KEEP_STATISTIC", true);
define("STOP_STATISTICS", true);
define("NO_AGENT_STATISTIC", "Y");
define("NOT_CHECK_PERMISSIONS",true);
define("BX_NO_ACCELERATOR_RESET", true);
define("DisableEventsCheck", true);
define("NO_AGENT_CHECK", true);

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

@set_time_limit(0);
@ignore_user_abort(true);

use Bitrix\Crm\Service\Container;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use Bitrix\Main\Type\DateTime;
use Local\Features\WorkDaysCalc\WorkDaysCalc;
use Local\Integrations\Tools\Loggers\LogToFile;
use Local\services\service_deal\RepeatedDealDefinition;

$ltf = new LogToFile('/home/bitrix/www/local/log/repeatedDealDefinitionLog');
$ltf->logData('---Механизм определения повторных обращений запущен---' . PHP_EOL);

try {
    if (!Loader::includeModule('crm')) {
        $ltf->logData('Не удалось подключить модуль crm, скрипт остановлен.');
        exit();
    }
} catch (LoaderException $e) {
    $ltf->logData($e->getMessage());
    exit();
}

$dealFactory = Container::getInstance()->getFactory(CCrmOwnerType::Deal);
$dealItems = $dealFactory->getItems([
    'filter' => [
        '=CATEGORY_ID' => 0,
        '!COMPANY_ID' => false,
        '<=DATE_CREATE' => '08.12.2024',
        '>=DATE_CREATE' => '08.11.2024',
    ],
    'order' => [
        'ID' => 'ASC',
    ],
    'select' => [
        'ID',
        'DATE_CREATE',
    ],
]);
unset($dealFactory);
$dealNumber = 0;
foreach ($dealItems as $dealItem) {
    $ltf->logData('------------------------------');
    $dealData = $dealItem->getCompatibleData();
    try {
        $startDate1M = (new DateTime($dealData['DATE_CREATE']))->add('-1 month')->format('d.m.Y');
    } catch (ObjectException $e) {
        $ltf->logData($e->getMessage());
        $ltf->logData('------------------------------' . PHP_EOL);
        continue;
    }
    try {
        $startDate3M = (new DateTime($dealData['DATE_CREATE']))->add('-3 months')->format('d.m.Y');
    } catch (ObjectException $e) {
        $ltf->logData($e->getMessage());
        $ltf->logData('------------------------------' . PHP_EOL);
        continue;
    }
    try {
        $endDate = (new DateTime($dealData['DATE_CREATE']))->format('d.m.Y');
    } catch (ObjectException $e) {
        $ltf->logData($e->getMessage());
        $ltf->logData('------------------------------' . PHP_EOL);
        continue;
    }
    try {
        $exclusionPeriodStartDate = (new DateTime($dealData['DATE_CREATE']))->format('d.m.Y');
        $exclusionPeriodStartDate = date('d.m.Y', WorkDaysCalc::addWorkDay(strtotime($exclusionPeriodStartDate), -10));
    } catch (ObjectException|LoaderException $e) {
        $ltf->logData($e->getMessage());
        $ltf->logData('------------------------------' . PHP_EOL);
        continue;
    }
    $params = [];
    $params[] = [
        'checkType' => 'onTheme',
        'startDate' => $startDate1M,
        'endDate' => $endDate,
        'fieldResult' => 'UF_CRM_DEAL_REPEATED_ON_THEME_1M',
        'fieldSource' => 'UF_CRM_DEAL_PREV_SOURCES_ON_THEME_1M',
        'fieldFirst' => 'UF_CRM_DEAL_FIRST_1M'
    ];
    $params[] = [
        'checkType' => 'onTheme',
        'startDate' => $startDate3M,
        'endDate' => $endDate,
        'fieldResult' => 'UF_CRM_DEAL_REPEATED_ON_THEME_3M',
        'fieldSource' => 'UF_CRM_DEAL_PREV_SOURCES_ON_THEME_3M',
        'fieldFirst' => 'UF_CRM_DEAL_FIRST_3M'
    ];
    $params[] = [
        'checkType' => 'backOffice',
        'startDate' => $startDate1M,
        'endDate' => $endDate,
        'exclusionPeriodStartDate' => $exclusionPeriodStartDate,
        'fieldResult' => 'UF_CRM_DEAL_REPEATED_BACK_OFFICE_1M',
        'fieldFirst' => 'UF_CRM_DEAL_FIRST_1M'
    ];
    $params[] = [
        'checkType' => 'backOffice',
        'startDate' => $startDate3M,
        'endDate' => $endDate,
        'exclusionPeriodStartDate' => $exclusionPeriodStartDate,
        'fieldResult' => 'UF_CRM_DEAL_REPEATED_BACK_OFFICE_3M',
        'fieldFirst' => 'UF_CRM_DEAL_FIRST_3M'
    ];
    $params[] = [
        'checkType' => 'onGroup',
        'startDate' => $startDate1M,
        'endDate' => $endDate,
        'fieldResult' => 'UF_CRM_DEAL_REPEATED_ON_GROUP_1M',
        'fieldSource' => 'UF_CRM_DEAL_PREV_SOURCES_GROUP_1M',
        'fieldFirst' => 'UF_CRM_DEAL_GROUP_FIRST_1M'
    ];
    $params[] = [
        'checkType' => 'onGroup',
        'startDate' => $startDate3M,
        'endDate' => $endDate,
        'fieldResult' => 'UF_CRM_DEAL_REPEATED_ON_GROUP_3M',
        'fieldSource' => 'UF_CRM_DEAL_PREV_SOURCES_GROUP_3M',
        'fieldFirst' => 'UF_CRM_DEAL_GROUP_FIRST_3M'
    ];
    try {
        $rdd = new RepeatedDealDefinition($dealData['ID']);
    } catch (ObjectPropertyException|ArgumentException|LoaderException|SystemException $e) {
        $ltf->logData($e->getMessage());
        $ltf->logData('------------------------------' . PHP_EOL);
        continue;
    }
    try {
        $rdd->isDealRepeated($params);
    } catch (ArgumentException|SystemException $e) {
        $ltf->logData($e->getMessage());
        $ltf->logData('------------------------------' . PHP_EOL);
    }
    $ltf->logData('Идентификатор сделки: ' . $dealData['ID']);
    $ltf->logData('Начальная дата (-1 мес.): ' . $startDate1M);
    $ltf->logData('Начальная дата (-3 мес.): ' . $startDate3M);
    $ltf->logData('Конечная дата: ' . $endDate);
    $ltf->logData('Дата начала периода исключения: ' . $exclusionPeriodStartDate);
    $ltf->logData('------------------------------' . PHP_EOL);
    $dealNumber++;
    unset($rdd, $dealData, $startDate1M, $startDate3M, $endDate, $exclusionPeriodStartDate, $params);
}
$ltf->logData('Кол-во сделок: ' . $dealNumber . PHP_EOL);
$ltf->logData('---Механизм определения повторных обращений остановлен---', [], true);

CMain::FinalActions();
?>