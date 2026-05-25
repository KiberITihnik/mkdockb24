<?php

use Bitrix\Crm\Service\Container;
use Bitrix\Main\Loader;
use Bitrix\Main\ORM\Objectify\EntityObject;
use Local\Integrations\Tools\CsvFiles\CsvFileService;
use Bitrix\Iblock\Iblock;
use Bitrix\Iblock\ORM\PropertyValue;
use Bitrix\Main\Type\DateTime;

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
$DOCUMENT_ROOT = $_SERVER['DOCUMENT_ROOT'];

const NO_AGENT_CHECK = true;
const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = 'Y';
const NOT_CHECK_PERMISSIONS = true;
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;

/** ID элемента "ЮЛ" для инфоблока "Типы лицевых счетов" */
const UL_ID = 3442376;
/** ID значения "Напряжение" свойства "Вид трансформатора" инфоблока "Трансформаторы"  */
const VOLTAGE_ID = 313;
/** ID значения "Ток" свойства "Вид трансформатора" инфоблока "Трансформаторы"  */
const CURRENT_ID = 315;
/** ID значения "МКД" списочного поля "МКД/Прочие" для компании */
const MKD_ID = 1107;
/** ID значения "Прочие" списочного поля "МКД/Прочие" для компании */
const OTHERS_ID = 1109;
const LOG_DATE_FORMAT = 'd-m-Y H:i:s';

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

@set_time_limit(0);
@ignore_user_abort(true);

echo 'Время старта скрипта: ' . date(LOG_DATE_FORMAT . PHP_EOL);

// Читаем и пытаемся расшифровать конфигурацию пришедшую из local/lib/uploads/ul/pu/Service.php
$config = base64_decode($argv[1], true);
if (!$config) {
    exit(date(LOG_DATE_FORMAT) . '  |  Ошибка! Не удалось расшифровать строку конфигурации с помощью base64_decode.' . PHP_EOL);
}
$configSet = json_decode($config, true);
unset($config);

// Проверяем корректность конфигурации по ключам
if (empty($configSet['DATA_TYPE'])) {
    die(date(LOG_DATE_FORMAT) . '  |  Ошибка! Не удается расшифровать конфигурационный ключ: DEVICE_TYPE');
} else {
    echo 'Тип устройства: ' . $configSet['DATA_TYPE'] . PHP_EOL;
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

try {
    // Подключаем необходимые модули
    if (!Loader::includeModule('crm')) {
        file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Не удалось подключить модуль "crm".' . PHP_EOL, FILE_APPEND);
        exit();
    }
    if (!Loader::includeModule('iblock')) {
        file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Не удалось подключить модуль "iblock".' . PHP_EOL, FILE_APPEND);
        exit();
    }

    switch ($configSet['DATA_TYPE']) {
        case 'METERING_DEVICES':
            $iblockEntityClass = Iblock::wakeUp(CS_IBLOCK_METERING_DEVICES_ID)->getEntityDataClass();
            break;
        case 'VOLTAGE_TRANSFORMERS':
        case 'CURRENT_TRANSFORMERS':
            $iblockEntityClass = Iblock::wakeUp(CS_IBLOCK_TRANSFORMERS_ID)->getEntityDataClass();
            break;
        default:
            file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Некорректный тип данных.' . PHP_EOL, FILE_APPEND);
            exit();
    }

    $companyFactory = Container::getInstance()->getFactory(CCrmOwnerType::Company);
    if (empty($companyFactory)) {
        file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Не удалось получить фабрику компании.' . PHP_EOL, FILE_APPEND);
        exit();
    }

    $csvFileService = new CsvFileService();
    $rowCounter = 0;
    foreach ($csvFileService->readCsvFileYield($configSet['PART_FILE'], 1000) as $row) {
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

        if (!empty($arData['ACCOUNT_NUMBER'])) {
            // Поиск объекта по номеру договора
            $companyData = $companyFactory->getItems(['filter' => ['=TITLE' => $arData['ACCOUNT_NUMBER']], 'select' => ['ID'], 'limit' => 1])[0];
            if (empty($companyData['ID'])) {
                file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Не удалось найти объект "' . $arData['ACCOUNT_NUMBER'] . '", строка №' . $rowCounter . '.' . PHP_EOL, FILE_APPEND);
                continue;
            }

            if ($configSet['DATA_TYPE'] == 'METERING_DEVICES') {
                // Обновление объекта
                switch ($arData['EO_TYPE']) {
                    case 'МКД':
                        $companyData->set('UF_CRM_COMPANY_6682655157613', MKD_ID);
                        break;
                    case 'Прочие':
                        $companyData->set('UF_CRM_COMPANY_6682655157613', OTHERS_ID);
                        break;
                    default:
                        $companyData->set('UF_CRM_COMPANY_6682655157613', null);
                }

                $updateOperation = $companyFactory->getUpdateOperation($companyData)
                    ->disableCheckAccess()
                    ->disableAutomation()
                    ->disableBizProc()
                    ->disableFieldProcession();
                $updateResult = $updateOperation->launch();
                if ($updateResult->isSuccess()) {
                    echo date(LOG_DATE_FORMAT) . '  |  Обновлена компания с ID "' . $companyData['ID'] . '", строка №' . $rowCounter . '.' . PHP_EOL;
                } else {
                    file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Не удалось обновить компанию с ID "' . $companyData['ID'] . '", строка №' . $rowCounter . ', описание ошибки: ' . print_r($updateResult->getErrorMessages(), true) . PHP_EOL, FILE_APPEND);
                }
            }
        } else {
            file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Столбец "ACCOUNT_NUMBER" должен быть заполнен, строка №' . $rowCounter . '.' . PHP_EOL, FILE_APPEND);
            continue;
        }

        // Подготавливаем фильтр для поиска ПУ/трансформатора
        switch ($configSet['DATA_TYPE']) {
            case 'METERING_DEVICES':
                if (empty($arData['MTR_ID'])) {
                    file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Пустой идентификатор из внешней системы "MTR_ID", строка №' . $rowCounter . '.' . PHP_EOL, FILE_APPEND);
                    continue 2;
                }
                $filter = ['=MTR_ID.VALUE' => $arData['MTR_ID']];
                break;
            case 'VOLTAGE_TRANSFORMERS':
            case 'CURRENT_TRANSFORMERS':
                if (empty($arData['ITEM_ID'])) {
                    file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Пустой идентификатор из внешней системы "ITEM_ID", строка №' . $rowCounter . '.' . PHP_EOL, FILE_APPEND);
                    continue 2;
                }
                $filter = ['=NAME' => $arData['ITEM_ID']];
                break;
            default:
                file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Некорректный тип данных, строка №' . $rowCounter . '.' . PHP_EOL, FILE_APPEND);
                exit();
        }

        $objElement = $iblockEntityClass::getList(['filter' => $filter, 'limit' => 1])->fetchObject();

        // Если ПУ/трансформатора нет в Битрикс24 создаём новый
        if (empty($objElement)) {
            echo date(LOG_DATE_FORMAT) . '  |  Строка №' . $rowCounter . '. Не удалось найти элемент по фильтру "' . print_r($filter, true) . '", будет создан новый.' . PHP_EOL;
            /** @var EntityObject $objElement */
            $objElement = $iblockEntityClass::createObject();
            if ($configSet['DATA_TYPE'] === 'METERING_DEVICES') {
                $objElement->set('MTR_ID', new PropertyValue($arData['MTR_ID']));
            }
            $objElement->set('ACTIVE', 'Y');
            $objElement->set('CREATED_BY', CS_USER_ADMIN_ID);
        } else {
            echo date(LOG_DATE_FORMAT) . '  |  Строка №' . $rowCounter . '. По внешнему идентификатору найден элемент "' . $objElement->getId() . '".' . PHP_EOL;
        }
        $objElement->set('MODIFIED_BY', CS_USER_ADMIN_ID);
        $objElement->set('OBEKT', new PropertyValue($companyData['ID']));
        switch ($configSet['DATA_TYPE']) {
            case 'METERING_DEVICES':
                if (empty($arData['SERIAL_NBR'])) {
                    $objElement->set('NAME', 'Номер отсутствует');
                } else {
                    $objElement->set('NAME', $arData['SERIAL_NBR']);
                }
                $objElement->set('TIP_LITSEVOGO_SCHYETA', new PropertyValue(UL_ID));
                $objElement->set('NET_COMPANY', new PropertyValue($arData['NET_COMPANY']));
                $objElement->set('DATA_SLEDUYUSHCHEY_POVERKI_PU', new PropertyValue($arData['OP_MPI_PU']));
                $objElement->set('PREMISE_NAME', new PropertyValue($arData['PREMISE_NAME']));
                $objElement->set('TIP_PU', new PropertyValue($arData['TYPE_PU']));
                $objElement->set('PP_MPI_PU', new PropertyValue($arData['PP_MPI_PU']));
                $objElement->set('MPI_LET_PU', new PropertyValue($arData['MPI_LET_PU']));
                $objElement->set('ADRES_OBEKTA', new PropertyValue($arData['ADDRESS']));
                break;
            case 'VOLTAGE_TRANSFORMERS':
                $objElement->set('NAME', $arData['ITEM_ID']);
                $objElement->set('TYPE_TR', new PropertyValue(VOLTAGE_ID));
                $objElement->set('MOD_NAME', new PropertyValue($arData['MOD_NAME_TN']));
                if (!empty($arData['PP_MPI_TN'])) {
                    $objElement->set('PP_MPI', new PropertyValue(new DateTime($arData['PP_MPI_TN'], 'Y-m-d H:i:s')));
                } else {
                    $objElement->set('PP_MPI', new PropertyValue(''));
                }
                $objElement->set('MPI_LET', new PropertyValue($arData['MPI_LET_TN']));
                if (!empty($arData['OP_MPI_TN'])) {
                    $objElement->set('OP_MPI', new PropertyValue(new DateTime($arData['OP_MPI_TN'], 'Y-m-d H:i:s')));
                } else {
                    $objElement->set('OP_MPI', new PropertyValue(''));
                }
                break;
            case 'CURRENT_TRANSFORMERS':
                $objElement->set('NAME', $arData['ITEM_ID']);
                $objElement->set('TYPE_TR', new PropertyValue(CURRENT_ID));
                $objElement->set('MOD_NAME', new PropertyValue($arData['MOD_NAME_TT']));
                if (!empty($arData['PP_MPI_TT'])) {
                    $objElement->set('PP_MPI', new PropertyValue(new DateTime($arData['PP_MPI_TT'], 'Y-m-d H:i:s')));
                } else {
                    $objElement->set('PP_MPI', new PropertyValue(''));
                }
                $objElement->set('MPI_LET', new PropertyValue($arData['MPI_LET_TT']));
                if (!empty($arData['OP_MPI_TT'])) {
                    $objElement->set('OP_MPI', new PropertyValue(new DateTime($arData['OP_MPI_TT'], 'Y-m-d H:i:s')));
                } else {
                    $objElement->set('OP_MPI', new PropertyValue(''));
                }
                break;
            default:
                file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Некорректный тип данных, строка №' . $rowCounter . '.' . PHP_EOL, FILE_APPEND);
                exit();
        }
        $saveResult = $objElement->save();
        if ($saveResult->isSuccess()) {
            echo date(LOG_DATE_FORMAT) . '  |  Строка №' . $rowCounter . '. Элемент "' . $objElement->getId() . '" успешно сохранён.' . PHP_EOL;
        } else {
            file_put_contents($configSet['ERROR_LOG_FILE_PATH'], date(LOG_DATE_FORMAT) . '  |  Не удалось сохранить элемент, строка №' . $rowCounter . '.' . PHP_EOL, FILE_APPEND);
        }

        if (($rowCounter % 100) === 0) {
            echo PHP_EOL . '------------------------------------------------------------' . PHP_EOL;
            echo 'Использовано памяти: ' . round(memory_get_usage() / 1024 / 1024) . ' МБ' . PHP_EOL;
            echo '------------------------------------------------------------' . PHP_EOL . PHP_EOL;
        }
    }
    echo 'Время завершения скрипта: ' . date(LOG_DATE_FORMAT);
} catch (Exception $e) {
    file_put_contents($configSet['ERROR_LOG_FILE_PATH'], $e->getMessage() . PHP_EOL, FILE_APPEND);
    exit();
}

\CMain::FinalActions();