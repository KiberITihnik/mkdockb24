<?php

// 30 03 14 02 * /usr/bin/php -f /home/bitrix/www/local/php_interface/cron/runUpdateDeals.php > /home/bitrix/www/local/log/updatingDeals_1201.log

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

@set_time_limit(0);
@ignore_user_abort(true);

use Bitrix\Crm\DealTable;
use Bitrix\Tasks\Internals\TaskTable;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;

try {
    if (!Loader::includeModule('crm')) {
        exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось подключить модуль "crm".' . PHP_EOL);
    }
    if (!Loader::includeModule('tasks')) {
        exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось подключить модуль "tasks".' . PHP_EOL);
    }
    if (!Loader::includeModule('bizproc')) {
        exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось подключить модуль "bizproc".' . PHP_EOL);
    }
} catch (LoaderException $e) {
    exit(date('d-m-Y H:i:s') . '  |  Ошибка! ' . $e->getMessage() . PHP_EOL);
}

try {
    $objTaskList = TaskTable::getList([
        'select' => [
            'ID',
            'UF_CRM_TASK'
        ],
        'filter' => [
            'UF_CRM_TASK' => 'D_%',
        ],
        'order' => [
            'ID' => 'ASC'
        ]
    ]);
} catch (ObjectPropertyException|ArgumentException|SystemException $e) {
    exit(date('d-m-Y H:i:s') . '  |  Ошибка! ' . $e->getMessage() . PHP_EOL);
}
$arrTasks = [];
foreach ($objTaskList as $objTask) {
    $strDealId = substr($objTask['UF_CRM_TASK'][0], 2);
    if (empty($strDealId)) continue;
    $arrTasks[] = $strDealId;
}
unset($objTaskList, $objTask, $strDealId);
if (empty($arrTasks)) {
    exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить список задач.' . PHP_EOL);
}

try {
    $objDealList = DealTable::getList([
        'select' => [
            'ID'
        ],
        'filter' => [
            'CATEGORY_ID' => 0,
            '!UF_CRM_1615535331993' => false,
            [
                'LOGIC' => 'OR',
                ['STAGE_ID' => 'NEW'],
                ['STAGE_ID' => '1']
            ]
        ],
        'order' => [
            'ID' => 'ASC'
        ]
    ]);
} catch (ObjectPropertyException|ArgumentException|SystemException $e) {
    exit(date('d-m-Y H:i:s') . '  |  Ошибка! ' . $e->getMessage() . PHP_EOL);
}

$intErrorsCount = 0;
$intDealsAutomated = 0;
foreach ($objDealList as $objDeal) {
    if (!in_array($objDeal['ID'], $arrTasks)) {
        $arrErrors = [];
        $errorMessage = '';
        CBPDocument::startWorkflow(
            462, // Обращение. Автоматизация обращений
            ['crm', 'CCrmDocumentDeal', 'DEAL_' . $objDeal['ID']],
            ['TargetUser' => 'user_3073'], // Администратор портала
            $arrErrors
        );
        if (!empty($arrErrors)) {
            $intErrorsCount++;
            foreach ($arrErrors as $e) {
                $errorMessage .= $e['message'] . PHP_EOL;
            }
            echo date('d-m-Y H:i:s') . '  |  Ошибка! ' . $errorMessage . PHP_EOL;
        } else {
            $intDealsAutomated++;
            echo date('d-m-Y H:i:s') . '  |  В обрещении [' . $objDeal['ID'] . '] запущен бизнес-процесс.' . PHP_EOL;
        }
    }
}

echo '------------------------------' . PHP_EOL .
    'Завершено в ' . date('d-m-Y H:i:s') . '.' . PHP_EOL .
    'Бизнес-процессов запущено: ' . $intDealsAutomated . '.' . PHP_EOL .
    'Количество ошибок: ' . $intErrorsCount . '.' . PHP_EOL . PHP_EOL;

\CMain::FinalActions();