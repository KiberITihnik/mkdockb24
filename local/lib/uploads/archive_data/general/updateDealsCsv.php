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

use Bitrix\Crm\Service\Container;
use Bitrix\Iblock\SectionTable;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectException;
use Bitrix\Main\Type\Date;
use Bitrix\Tasks\TaskTable;
use Local\Integrations\Tools\CsvFiles\CsvFileService;
use Bitrix\Crm\StatusTable;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use Bitrix\Main\UserTable;

global $DB;

$config = base64_decode($argv[1], true);
if ($config === false) exit(date('d-m-Y H:i:s') . '  |  Не удалось декодировать поступившую конфигурацию.' . PHP_EOL);
$configSet = json_decode($config, true);

if (empty($configSet['PART_FILE'])) exit(date('d-m-Y H:i:s') . '  |  Can not decode config key: PART_FILE');
if (empty($configSet['CSV_FILE_HEADERS'])) exit(date('d-m-Y H:i:s') . '  |  Can not decode config key: CSV_FILE_HEADERS');

try {
    if (!Loader::includeModule('tasks')) exit(date('d-m-Y H:i:s') . '  |  Не удалось подклчюить модуль tasks');
} catch (LoaderException $e) {
    exit(date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL);
}

echo 'Время начала: ' . date('d-m-Y H:i:s') . '.' . PHP_EOL;

$csvFileService = new CsvFileService();

$intLinesCount = 0;
$dealsUpdated = 0;
$intErrorsCount = 0;
echo date('d-m-Y H:i:s') . '  |  Старт загрузки данных по сделкам...' . PHP_EOL;
foreach ($csvFileService->readCsvFileYield($configSet['PART_FILE'], $buffer = 8192) as $row) {
    $intLinesCount++;
    if (!$row) break;

    $clearRow = $csvFileService::clearBadCharsInArray($row);
    if (count($configSet['CSV_FILE_HEADERS']) !== count($clearRow))
    {
        $intErrorsCount++;
        echo date('d-m-Y H:i:s') . '  |  Ошибка! Строка № ' . $intLinesCount . ' содержит некорректное количество столбоцов.' . PHP_EOL;
        continue;
    }
    $arrData = array_combine($configSet['CSV_FILE_HEADERS'], $clearRow);

    if (empty($arrData['ID'])) {
        $intErrorsCount++;
        echo date('d-m-Y H:i:s') . '  |  Ошибка! Пустое значение в столбце "ID". Строка № ' . $intLinesCount . '.' . PHP_EOL;
        continue;
    }

    try {
        $arrTaskData = TaskTable::getList(['select' => ['ID'], 'filter' => ['UF_CRM_TASK' => 'D_' . $arrData['ID'], '!STATUS' => 5], 'limit' => 1])->fetch();
    } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
        $intErrorsCount++;
        echo date('d-m-Y H:i:s') . '  |  Ошибка! ' . $e->getMessage() . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
        continue;
    }
    if (empty($arrTaskData['ID'])) {
        $intErrorsCount++;
        echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти открытую задачу с привязкой к сделке [' . $arrData['ID'] . ']. Строка № ' . $intLinesCount . '.' . PHP_EOL;
        continue;
    }

    try {
        $taskObj = \CTaskItem::getInstance($arrTaskData['ID'], 3073);
    } catch (CTaskAssertException $e) {
        $intErrorsCount++;
        echo date('d-m-Y H:i:s') . '  |  Ошибка! ' . $e->getMessage() . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
        continue;
    }
    try {
        \CTaskCommentItem::add($taskObj, [
            'AUTHOR_ID' => 3073,
            'POST_MESSAGE' => 'ПУ соответствует требованиям НТД (работы выполнены в 2024 году).',
            'AUX' => 'N'
        ]);
    } catch (ObjectException|TasksException $e) {
        $intErrorsCount++;
        echo date('d-m-Y H:i:s') . '  |  Ошибка! ' . $e->getMessage() . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
        continue;
    }
    try {
        $taskObj->update(['STATUS' => 5]);
    } catch (TasksException $e) {
        $intErrorsCount++;
        echo date('d-m-Y H:i:s') . '  |  Ошибка! ' . $e->getMessage() . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
        continue;
    }
    $dealsUpdated++;
    echo date('d-m-Y H:i:s') . '  |  Сделка [' . $arrData['ID'] . '] с привязкой к задаче [' . $arrTaskData['ID'] . '] обновлена. Строка № ' . $intLinesCount . '.' . PHP_EOL;
}
echo '------------------------------' . PHP_EOL .
     'Загрузка завершена в ' . date('d-m-Y H:i:s') . '.' . PHP_EOL .
     'Всего прочитано строк: ' . $intLinesCount . '.' . PHP_EOL .
     'Сделок обновлено: ' . $dealsUpdated . '.' . PHP_EOL .
     'Количество ошибок: ' . $intErrorsCount . '.' . PHP_EOL . PHP_EOL;

\CMain::FinalActions();