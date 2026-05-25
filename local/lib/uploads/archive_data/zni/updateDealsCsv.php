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
    if (!Loader::includeModule('crm')) exit(date('d-m-Y H:i:s') . '  |  Не удалось подклчюить модуль crm');
    if (!Loader::includeModule('iblock')) exit(date('d-m-Y H:i:s') . '  |  Не удалось подклчюить модуль iblock');
} catch (LoaderException $e) {
    exit(date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL);
}

echo 'Время начала: ' . date('d-m-Y H:i:s') . '.' . PHP_EOL;

$csvFileService = new CsvFileService();

// Получение Factory сделки
$dealFactory = Container::getInstance()->getFactory(CCrmOwnerType::Deal);
if (empty($dealFactory)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить Factory сделки.');

// Получение всех пользователей
echo date('d-m-Y H:i:s') . '  |  Получение всех пользователей...' . PHP_EOL;
try {
    $objUsers = UserTable::getList(['select' => ['ID', 'NAME', 'LAST_NAME', 'SECOND_NAME']]);
} catch (ObjectPropertyException|SystemException|ArgumentException $e) {
    exit(date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL);
}
$arrUsers = [];
foreach ($objUsers as $objUser) {
    $arrUsers[$objUser['ID']] = '';
    if (!empty($objUser['LAST_NAME'])) {
        $arrUsers[$objUser['ID']] .= $objUser['LAST_NAME'];
    }
    if (!empty($objUser['NAME'])) {
        $arrUsers[$objUser['ID']] .= ' ' . $objUser['NAME'];
    }
    if (!empty($objUser['SECOND_NAME'])) {
        $arrUsers[$objUser['ID']] .= ' ' . $objUser['SECOND_NAME'];
    }
    $arrUsers[$objUser['ID']] = trim($arrUsers[$objUser['ID']]);
}
unset($objUsers, $objUser);
if (empty($arrUsers)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить список пользователей.');
echo date('d-m-Y H:i:s') . '  |  Все пользователи получены.' . PHP_EOL;

$intLinesCount = 0;
$dealsUpdated = 0;
$intErrorsCount = 0;
echo date('d-m-Y H:i:s') . '  |  Старт загрузки данных по ЗНИ...' . PHP_EOL;
foreach ($csvFileService->readCsvFileYield($configSet['PART_FILE'], $buffer = 8192) as $row) {
    $intLinesCount++;
    if (!$row) break;

    $clearRow = $csvFileService::clearBadCharsInArray($row);
    if (count($configSet['CSV_FILE_HEADERS']) !== count($clearRow))
    {
        echo date('d-m-Y H:i:s') . '  |  Ошибка! Строка № ' . $intLinesCount . ' содержит некорректное количество столбоцов.' . PHP_EOL;
        continue;
    }
    $arrData = array_combine($configSet['CSV_FILE_HEADERS'], $clearRow);

    if (empty($arrData['ID'])) {
        echo date('d-m-Y H:i:s') . '  |  Ошибка! Пустое значение в столбце "ID". Строка № ' . $intLinesCount . '.' . PHP_EOL;
        continue;
    }
    if (empty($arrData['INITSIATOR-ZNI'])) {
        echo date('d-m-Y H:i:s') . '  |  Ошибка! Пустое значение в столбце "Инициатор ЗНИ". Строка № ' . $intLinesCount . '.' . PHP_EOL;
        continue;
    } else {
        $ZNIInitiatorId = array_search($arrData['INITSIATOR-ZNI'], $arrUsers);
        if (empty($ZNIInitiatorId)) {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти инициатора ЗНИ: ' . $arrData['INITSIATOR-ZNI'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }
    }

    $dealItem = $dealFactory->getItems(['select' => ['ID', 'UF_CRM_1737433252'], 'filter' => ['=UF_CRM_1737433252' => $arrData['ID']], 'limit' => 1])[0];
    if (!empty($dealItem) && $dealItem['UF_CRM_1737433252'] == $arrData['ID']) {
        $dealItem->setCreatedBy($ZNIInitiatorId);
        $dealUpdateOperation = $dealFactory->getUpdateOperation($dealItem)->disableCheckAccess()->disableBizProc()->disableAutomation();
        $dealUpdateResult = $dealUpdateOperation->launch();
        if ($dealUpdateResult->isSuccess()) {
            echo date('d-m-Y H:i:s') . '  |  Документ ЗНИ - ' . $dealItem->getId() . ' был успешно изменён.' . PHP_EOL;
        } else {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось изменить документ ЗНИ - ' . $dealItem->getId() . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
        }
    } else {
        echo date('d-m-Y H:i:s') . '  |  Не удалось найти ЗНИ со старым идентификатором [' . $arrData['ID'] . ']. Строка № ' . $intLinesCount . '.' . PHP_EOL;
    }
}
echo '------------------------------' . PHP_EOL .
     'Загрузка завершена в ' . date('d-m-Y H:i:s') . '.' . PHP_EOL .
     'Всего прочитано строк: ' . $intLinesCount . '.' . PHP_EOL .
     'ЗНИ обновлено: ' . $dealsUpdated . '.' . PHP_EOL .
     'Количество ошибок: ' . $intErrorsCount . '.' . PHP_EOL . PHP_EOL;

\CMain::FinalActions();