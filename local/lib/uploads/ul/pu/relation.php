<?php

use Bitrix\Crm\Service\Container;
use Bitrix\Iblock\Iblock;
use Bitrix\Iblock\ORM\PropertyValue;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use Local\Integrations\Tools\CsvFiles\CsvFileService;

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
$DOCUMENT_ROOT = $_SERVER['DOCUMENT_ROOT'];

const NO_AGENT_CHECK = true;
const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = 'Y';
const NOT_CHECK_PERMISSIONS = true;
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;
const LOG_DATE_FORMAT = 'd-m-Y H:i:s';

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

@set_time_limit(0);
@ignore_user_abort(true);

echo 'Время старта скрипта: ' . date(LOG_DATE_FORMAT . PHP_EOL);

// Читаем и пытаемся расшифровать конфигурацию пришедшую из PUUploadService.php
$config = base64_decode($argv[1], true);
if (!$config) {
    exit(date(LOG_DATE_FORMAT) . '  |  Ошибка! Не удалось расшифровать строку конфигурации с помощью base64_decode.'
        . PHP_EOL);
}
$configSet = json_decode($config, true);
unset($config);

// Проверяем корректность конфигурации по ключам
if (empty($configSet['DATA_TYPE'])) {
    die(date(LOG_DATE_FORMAT) . '  |  Ошибка! Не удается расшифровать конфигурационный ключ: DEVICE_TYPE');
} else {
    echo 'Тип данных: ' . $configSet['DATA_TYPE'] . PHP_EOL;
}
if (empty($configSet['PART_FILE'])) {
    die(date(LOG_DATE_FORMAT) . '  |  Ошибка! Не удается расшифровать конфигурационный ключ: PART_FILE');
} else {
    echo 'Путь до CSV-файла: ' . $configSet['PART_FILE'] . PHP_EOL;
}
if (empty($configSet['ERROR_LOG_FILE_PATH'])) {
    die(date(LOG_DATE_FORMAT) . '  |  Ошибка! Не удается расшифровать конфигурационный ключ: ERROR_LOG_FILE_PATH');
} else {
    echo 'Путь до файла с ошибками: ' . $configSet['ERROR_LOG_FILE_PATH'] . PHP_EOL;
}
if (empty($configSet['CSV_FILE_HEADERS'])) {
    die(date(LOG_DATE_FORMAT) . '  |  Ошибка! Не удается расшифровать конфигурационный ключ: CSV_FILE_HEADERS');
} else {
    echo 'Заголовки CSV-файла: ' . print_r($configSet['CSV_FILE_HEADERS'], true) . PHP_EOL;
}

// Подключаем необходимые модули
try {
    if (!Loader::includeModule('crm')) {
        file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Не удалось подключить модуль "crm".' . PHP_EOL, FILE_APPEND);
        exit();
    }
    if (!Loader::includeModule('iblock')) {
        file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Не удалось подключить модуль "iblock".' . PHP_EOL, FILE_APPEND);
        exit();
    }
} catch (LoaderException $e) {
    file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
    exit();
}

if ($configSet['DATA_TYPE'] != 'PU_TR_RELATION') {
    file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Некорректный тип данных.' . PHP_EOL, FILE_APPEND);
    exit();
}

$companyFactory = Container::getInstance()->getFactory(CCrmOwnerType::Company);
if (empty($companyFactory)) {
    file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Не удалось получить фабрику компании.' . PHP_EOL, FILE_APPEND);
    exit();
}

$trIblockEntityClass = Iblock::wakeUp(CS_IBLOCK_TRANSFORMERS_ID)->getEntityDataClass();
$puIblockEntityClass = Iblock::wakeUp(CS_IBLOCK_METERING_DEVICES_ID)->getEntityDataClass();

$csvFileService = new CsvFileService();
$rowCounter = 0;
foreach ($csvFileService->readCsvFileYield($configSet['PART_FILE'], 100) as $row) {
    $rowCounter++;
    if (!$row) {
        file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Не удалось прочитать строку №' . $rowCounter . '.' . PHP_EOL, FILE_APPEND);
        continue;
    }

    $clearRow = $csvFileService::clearBadCharsInArray($row);
    if (count($configSet['CSV_FILE_HEADERS']) !== count($clearRow)) {
        file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Некорректное количество столбцов в строке №' . $rowCounter . '.' . PHP_EOL, FILE_APPEND);
        continue;
    }
    $arData = array_combine($configSet['CSV_FILE_HEADERS'], $clearRow);
    unset($clearRow);

    if (empty($arData['ITEM_ID'])) {
        file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Пустое значение "ITEM_ID" в строке №' . $rowCounter . '.' . PHP_EOL, FILE_APPEND);
        continue;
    }

    // Ищем трансформатор по ID из внешней системы
    try {
        $trElementList = $trIblockEntityClass::getList(
            [
                'filter' => ['=NAME' => $arData['ITEM_ID']],
                'select' => ['ID']
            ]
        )->fetchCollection();
    } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
        file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Ошибка на строке №' . $rowCounter . '. Описание ошибки: ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
        exit();
    }

    // Подготавливаем массив ID трансформаторов в Битрикс24
    $trElementIds = [];
    foreach ($trElementList as $trElement) {
        try {
            $trElementIds[] = $trElement->get('ID');
        } catch (ArgumentException|SystemException $e) {
            file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Ошибка на строке №' . $rowCounter . '. Описание ошибки: ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
            exit();
        }
    }
    unset($trElementList, $trElement);
    if (empty($trElementIds)) {
        file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Не удалось найти трансформатор "' . $arData['ITEM_ID'] . '", строка №' . $rowCounter . '.' . PHP_EOL, FILE_APPEND);
        continue;
    }

    if (empty($arData['MTR_ID'])) {
        file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Пустое значение "MTR_ID" в строке №' . $rowCounter . '.' . PHP_EOL, FILE_APPEND);
        continue;
    }

    // Ищем ПУ по ID из внешней системы (MTR_ID)
    try {
        $puElementList = $puIblockEntityClass::getList(
            [
                'filter' => ['=MTR_ID.VALUE' => $arData['MTR_ID']],
                'select' => ['ID', 'ITEM_ID']
            ]
        )->fetchCollection();
    } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
        file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Ошибка на строке №' . $rowCounter . '. Описание ошибки: ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
        exit();
    }
    foreach ($puElementList as $puElement) {
        foreach ($trElementIds as $trElementId) {
            try {
                $puElement->addTo('ITEM_ID', new PropertyValue($trElementId));
            } catch (ArgumentException|SystemException $e) {
                file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Ошибка на строке №' . $rowCounter . '. Описание ошибки: ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
                exit();
            }
        }
        try {
            $saveResult = $puElement->save();
        } catch (Exception $e) {
            file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Ошибка на строке №' . $rowCounter . '. Описание ошибки: ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
            exit();
        }
        if (!$saveResult->isSuccess()) {
            file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Ошибка! Не удалось сохранить элемент, строка №' . $rowCounter . '. Описание ошибки: ' . print_r($saveResult->getErrorMessages(), true) . PHP_EOL, FILE_APPEND);
        }
    }
    unset($puElement, $puElementData, $trElementIds, $trElementId);
}

echo 'Время завершения скрипта: ' . date(LOG_DATE_FORMAT);

\CMain::FinalActions();