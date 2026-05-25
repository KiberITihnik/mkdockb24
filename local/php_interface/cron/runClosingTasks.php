<?php

// 00 02 22 02 * /usr/bin/php -f /home/bitrix/www/local/php_interface/cron/runClosingTasks.php > /home/bitrix/www/local/log/closingTasks_6665.log

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
$DOCUMENT_ROOT = $_SERVER['DOCUMENT_ROOT'];

const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = 'Y';
const NOT_CHECK_PERMISSIONS = true;
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;
const NO_AGENT_CHECK = true;

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

@set_time_limit(10800);
@ignore_user_abort(true);

use Bitrix\Crm\CompanyTable;
use Bitrix\Crm\DealTable;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use Bitrix\Tasks\Internals\TaskTable;
use Local\Integrations\Tools\Loggers\LogToFile;

$objLTF = new LogToFile('/home/bitrix/www/local/log/closingTasks_8995');

try {
    if (!Loader::includeModule('tasks')) {
        $objLTF->logData('Ошибка! Не удалось подклчюить модуль "tasks".');
        exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось подклчюить модуль "tasks".' . PHP_EOL);
    }
    if (!Loader::includeModule('crm')) {
        $objLTF->logData('Ошибка! Не удалось подклчюить модуль "crm".');
        exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось подклчюить модуль "crm".' . PHP_EOL);
    }
} catch (LoaderException $e) {
    $objLTF->logData('Ошибка! ' . $e->getMessage());
    exit(date('d-m-Y H:i:s') . '  |  Ошибка! ' . $e->getMessage() . PHP_EOL);
}

// Получение обращений зарегистрированных в сентябре
$objLTF->logData('Получение обращений зарегистрированных в сентябре...');
echo date('d-m-Y H:i:s') . '  |  Получение обращений зарегистрированных в сентябре...' . PHP_EOL;
try {
    $objDealList = DealTable::getList([
        'filter' => [
            'CATEGORY_ID' => 0,
            '>=DATE_CREATE' => '01.09.2024',
            '<=DATE_CREATE' => '30.09.2024',
            '!COMPANY_ID' => false
        ],
        'select' => [
            'ID',
            'COMPANY_ID'
        ]
    ]);
} catch (ObjectPropertyException|SystemException|ArgumentException $e) {
    $objLTF->logData('Ошибка! ' . $e->getMessage());
    exit(date('d-m-Y H:i:s') . '  |  Ошибка! ' . $e->getMessage() . PHP_EOL);
}
$arrDeals = [];
foreach ($objDealList as $arrDeal) {
    try {
        $arrCompanyData = CompanyTable::getList([
            'filter' => [
                '=ID' => $arrDeal['COMPANY_ID']
            ],
            'select' => [
                'UF_CRM_1614584657198'
            ],
            'limit' => 1
        ])->fetch();
    } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
        $objLTF->logData('Ошибка! ' . $e->getMessage());
        exit();
    }
    if ($arrCompanyData['UF_CRM_1614584657198'] == 124) {
        $arrDeals[] = $arrDeal['ID'];
    }
}
unset($objDealList, $arrDeal);
if (empty($arrDeals)) {
    $objLTF->logData('Ошибка! Не удалось получить список обращений.');
    exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить список обращений.' . PHP_EOL);
}
$objLTF->logData('Все обращения по физ. лицам, зарегистрированные в сентябре,  получены.');
echo date('d-m-Y H:i:s') . '  |  Все обращения по физ. лицам, зарегистрированные в сентябре,  получены.' . PHP_EOL;

try {
    $objTaskList = TaskTable::getList([
        'filter' => [
            '>=CREATED_DATE' => '01.09.2024',
            '<=CREATED_DATE' => '30.09.2024',
            'UF_CRM_TASK' => 'D_%',
            '!STATUS' => 5
        ],
        'select' => [
            'ID',
            'UF_CRM_TASK'
        ]
    ]);
} catch (ObjectPropertyException|ArgumentException|SystemException $e) {
    $objLTF->logData('Ошибка! ' . $e->getMessage());
    exit(date('d-m-Y H:i:s') . '  |  Ошибка! ' . $e->getMessage() . PHP_EOL);
}
$intTaskClosed = 0;
$intErrorsCount = 0;
foreach ($objTaskList as $arrTask) {
    $intDealId = substr($arrTask['UF_CRM_TASK'][0], 2);
    if (!empty($intDealId) && in_array($intDealId, $arrDeals)) {
        try {
            $objTaskItem = \CTaskItem::getInstance($arrTask['ID'], 3073);
        } catch (CTaskAssertException $e) {
            $intErrorsCount++;
            $objLTF->logData('Ошибка! ' . $e->getMessage());
            echo date('d-m-Y H:i:s') . '  |  Ошибка! ' . $e->getMessage() . PHP_EOL;
            continue;
        }
        try {
            $objTaskItem->update(['STATUS' => 5]);
        } catch (TasksException $e) {
            $intErrorsCount++;
            $objLTF->logData('Ошибка! ' . $e->getMessage());
            echo date('d-m-Y H:i:s') . '  |  Ошибка! ' . $e->getMessage() . PHP_EOL;
            continue;
        }
        $intTaskClosed++;
        $objLTF->logData('Задача [' . $arrTask['ID'] . '] и обращение [' . $intDealId . '] завершены.');
        echo date('d-m-Y H:i:s') . '  |  Задача [' . $arrTask['ID'] . '] и обращение [' . $intDealId . '] завершены.' . PHP_EOL;
    }
}

$objLTF->logData('------------------------------' . PHP_EOL .
    'Скрипт завершил работу в ' . date('d-m-Y H:i:s') . '.' . PHP_EOL .
    'Задач закрыто: ' . $intTaskClosed . '.' . PHP_EOL .
    'Количество ошибок: ' . $intErrorsCount . '.');
echo '------------------------------' . PHP_EOL .
    'Скрипт завершил работу в ' . date('d-m-Y H:i:s') . '.' . PHP_EOL .
    'Задач закрыто: ' . $intTaskClosed . '.' . PHP_EOL .
    'Количество ошибок: ' . $intErrorsCount . '.' . PHP_EOL . PHP_EOL;

\CMain::FinalActions();