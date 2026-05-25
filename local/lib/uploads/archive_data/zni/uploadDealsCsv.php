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

// Получение значений для столбца "Срочность заявки"
echo date('d-m-Y H:i:s') . '  |  Получение значений для столбца "Срочность заявки"...' . PHP_EOL;
$objRequestUrgencyTypes = CUserFieldEnum::GetList(['ID' => 'ASC'], ['USER_FIELD_ID' => 533]);
$arrRequestUrgencyTypes = [];
while ($arrRequestUrgencyType = $objRequestUrgencyTypes->Fetch()) {
    $arrRequestUrgencyTypes[$arrRequestUrgencyType['ID']] = $arrRequestUrgencyType['VALUE'];
}
unset($objRequestUrgencyTypes, $arrRequestUrgencyType);
if (empty($arrRequestUrgencyTypes)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить значения для столбца "Срочность заявки".');
echo date('d-m-Y H:i:s') . '  |  Все значения для столбца "Срочность заявки" получены.' . PHP_EOL;

// Получение значений для столбца "Типы документа ЗНИ"
echo date('d-m-Y H:i:s') . '  |  Получение значений для столбца "Типы документа ЗНИ"...' . PHP_EOL;
$objZNIDocumentTypes = CUserFieldEnum::GetList(['ID' => 'ASC'], ['USER_FIELD_ID' => 545]);
$arrZNIDocumentTypes = [];
while ($arrZNIDocumentType = $objZNIDocumentTypes->Fetch()) {
    $arrZNIDocumentTypes[$arrZNIDocumentType['ID']] = $arrZNIDocumentType['VALUE'];
}
unset($objZNIDocumentTypes, $arrZNIDocumentType);
if (empty($arrZNIDocumentTypes)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить значения для столбца "Типы документа ЗНИ".');
echo date('d-m-Y H:i:s') . '  |  Все значения для столбца "Типы документа ЗНИ.' . PHP_EOL;

// Получение значений для столбца "Решение по реализации ЗНИ"
echo date('d-m-Y H:i:s') . '  |  Получение значений для столбца "Решение по реализации ЗНИ"...' . PHP_EOL;
$objZNIImplementationDecisionList = CUserFieldEnum::GetList(['ID' => 'ASC'], ['USER_FIELD_ID' => 1302]);
$arrZNIImplementationDecisionList = [];
while ($arrZNIImplementationDecision = $objZNIImplementationDecisionList->Fetch()) {
    $arrZNIImplementationDecisionList[$arrZNIImplementationDecision['ID']] = $arrZNIImplementationDecision['VALUE'];
}
unset($objZNIImplementationDecisionList, $arrZNIImplementationDecision);
if (empty($arrZNIImplementationDecisionList)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить значения для столбца "Решение по реализации ЗНИ".');
echo date('d-m-Y H:i:s') . '  |  Все значения для столбца "Решение по реализации ЗНИ.' . PHP_EOL;

// Получение списка всех подразделений
echo date('d-m-Y H:i:s') . '  |  Получение списка всех подразделений...' . PHP_EOL;
try {
    $objDepartments = SectionTable::getList(['filter' => ['IBLOCK_ID' => 1], 'select' => ['ID', 'NAME']]);
} catch (ObjectPropertyException|ArgumentException|SystemException $e) {
    exit(date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL);
}
$arrDepartments = [];
foreach ($objDepartments as $objDepartment) {
    $arrDepartments[$objDepartment['ID']] = $objDepartment['NAME'];
}
unset($objDepartments, $objDepartment);
if (empty($arrDepartments)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить список всех подразделений.');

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

echo date('d-m-Y H:i:s') . '  |  Получение списка стадий ЗНИ...' . PHP_EOL;
try {
    $objStages = StatusTable::getList(['filter' => ['=ENTITY_ID' => 'DEAL_STAGE_1'], 'select' => ['STATUS_ID', 'NAME']]);
} catch (ObjectPropertyException|ArgumentException|SystemException $e) {
    exit(date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL);
}
$arrStages = [];
foreach ($objStages as $objStage) {
    $arrStages[$objStage['STATUS_ID']] = $objStage['NAME'];
}
unset($objStages, $objStage);
if (empty($arrStages)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить список стадий ЗНИ.');
echo date('d-m-Y H:i:s') . '  |  Список стадий ЗНИ получен.' . PHP_EOL;

$arrMonths = [
    '01' => 'января',
    '02' => 'февраля',
    '03' => 'марта',
    '04' => 'апреля',
    '05' => 'мая',
    '06' => 'июня',
    '07' => 'июля',
    '08' => 'августа',
    '09' => 'сентября',
    '10' => 'октября',
    '11' => 'ноября',
    '12' => 'декабря'
];

$intLinesCount = 0;
$dealsCreated = 0;
$intErrorsCount = 0;
$columns = [];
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

    if (empty($DB->Query("
    (
    SELECT ID 
    FROM b_crm_deal 
    WHERE (b_crm_deal.ID = " . $arrData['ID'] . ") AND (DATE(b_crm_deal.DATE_CREATE) <= '2025-01-08'))
    UNION
    (
    SELECT VALUE_ID 
    FROM b_uts_crm_deal 
    WHERE b_uts_crm_deal.UF_CRM_1737433252 = " . $arrData['ID'] . "
    )")->Fetch())) {

        if (!empty($arrData['SROCHNOST-ZAYAVKI'])) {
            $arrRequestUrgencyTypeId = array_search($arrData['SROCHNOST-ZAYAVKI'], $arrRequestUrgencyTypes);
            if (empty($arrRequestUrgencyTypeId)) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти значения для столбца "Срочность заявки": ' . $arrData['SROCHNOST-ZAYAVKI'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        if (!empty($arrData['TIPY-DOKUMENTA-ZNI'])) {
            $arrZNIDocumentTypeId = array_search($arrData['TIPY-DOKUMENTA-ZNI'], $arrZNIDocumentTypes);
            if (empty($arrZNIDocumentTypeId)) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти тип документа ЗНИ: ' . $arrData['TIPY-DOKUMENTA-ZNI'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        } else {
            $intErrorsCount++;
            echo 'Ошибка! Пустое значение в столбце "Типы документа ЗНИ". Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }

        if (!empty($arrData['INITSIATOR-ZNI'])) {
            $ZNIInitiatorId = array_search($arrData['INITSIATOR-ZNI'], $arrUsers);
            if (empty($ZNIInitiatorId)) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти инициатора ЗНИ: ' . $arrData['INITSIATOR-ZNI'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        } else {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Пустое значение в столбце "Инициатор ЗНИ". Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }

        if (!empty($arrData['OTVETSTVENNIY'])) {
            $assignedById = array_search($arrData['OTVETSTVENNIY'], $arrUsers);
            if (empty($assignedById)) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти ответсвенного: ' . $arrData['OTVETSTVENNIY'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        } else {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Пустое значение в столбце "Ответственный". Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }

        /*if (!empty($arrData['PODRAZDELENIYE-INITSIATORA'])) {
            $departmentId = array_search($arrData['PODRAZDELENIYE-INITSIATORA'], $arrDepartments);
            if (empty($departmentId)) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти подразделение инициатора: ' . $arrData['PODRAZDELENIYE-INITSIATORA'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }*/

        if (!empty($arrData['RESHENIYE-PO-REALIZATSII-ZNI'])) {
            $implementationDecisionId = array_search($arrData['RESHENIYE-PO-REALIZATSII-ZNI'], $arrZNIImplementationDecisionList);
            if (empty($implementationDecisionId)) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти значение для столбца "Решение по реализации ЗНИ": ' . $arrData['RESHENIYE-PO-REALIZATSII-ZNI'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        /*if (!empty($arrData['STADIYA-OBRASCHENIYA'])) {
            $stageId = array_search($arrData['STADIYA-OBRASCHENIYA'], $arrStages);
            if (empty($stageId)) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти стадию ЗНИ: ' . $arrData['STADIYA-OBRASCHENIYA'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        } else {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Пустое значение в столбце "Стадия Обращения". Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }*/

        $dealItem = $dealFactory->createItem();
        try {
            $dealItem->setCategoryId(1); // Воронка
            $dealItem->set('UF_CRM_1737433252', $arrData['ID']); // Старый идентификатор
            $dealItem->setTitle($arrData['NAZVANIYE-OBRASCHENIYA']); // Название
            if (!empty($arrData['DATA-NACHALA-RABOT'])) {
                $arrDate = explode(' ', $arrData['DATA-NACHALA-RABOT']);
                $monthNumber = array_search($arrDate[1], $arrMonths);
                try {
                    $objWorkStartDate = new Date($arrDate[0] . '.' . $monthNumber . '.' . $arrDate[2]);
                } catch (ObjectException $e) {
                    $intErrorsCount++;
                    echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату начала работ для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                    continue;
                }
                $dealItem->set('UF_CRM_1621198217970', $objWorkStartDate); // Дата начала работ
            }
            if (!empty($arrData['DATA-REALIZATSII-ZNI'])) {
                $arrDate = explode(' ', $arrData['DATA-REALIZATSII-ZNI']);
                $monthNumber = array_search($arrDate[1], $arrMonths);
                try {
                    $objZNIImplementationDate = new Date($arrDate[0] . '.' . $monthNumber . '.' . $arrDate[2]);
                } catch (ObjectException $e) {
                    $intErrorsCount++;
                    echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату реализации ЗНИ для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                    continue;
                }
                $dealItem->set('UF_CRM_1619119279356', $objZNIImplementationDate); // Дата реализации ЗНИ
            }
            if (!empty($arrData['DATA-PRIYEMKI-RABOT'])) {
                try {
                    $objWorksDateAcceptance = new Date($arrData['DATA-PRIYEMKI-RABOT']);
                } catch (ObjectException $e) {
                    $intErrorsCount++;
                    echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату приемки работ для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                    continue;
                }
                $dealItem->set('UF_CRM_1620381200', $objWorksDateAcceptance); // Дата приемки работ
            }
            $dealItem->setStageId('C1:NEW'); // Стадия сделки
            if (!empty($arrRequestUrgencyTypeId)) $dealItem->set('UF_CRM_1621195564', $arrRequestUrgencyTypeId); // Важность
            if (!empty($arrData['SROK-ISPOLNENIYA'])) {
                try {
                    $objDueDate = new Date($arrData['SROK-ISPOLNENIYA']);
                } catch (ObjectException $e) {
                    $intErrorsCount++;
                    echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату срока исполнения для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                    continue;
                }
                $dealItem->set('UF_CRM_1621195620', $objDueDate); // Срок исполнения
            }
            if (!empty($arrData['OBOSNOVANIYE-SROCHNOSTI'])) $dealItem->set('UF_CRM_1621195609', $arrData['OBOSNOVANIYE-SROCHNOSTI']); // Обоснование срочности
            $dealItem->set('UF_CRM_PROPERTY_TIPY_DOKUMENTA_ZNI', $arrZNIDocumentTypeId); // Типы документа ЗНИ
            if (!empty($arrData['NAZVANIYE-DOKUMENTA-ZNI'])) $dealItem->set('UF_CRM_1613722228802', $arrData['NAZVANIYE-DOKUMENTA-ZNI']); // Название документа ЗНИ
            $dealItem->set('UF_CRM_1614328010', $ZNIInitiatorId); // Инициатор ЗНИ.
            // if (!empty($departmentId)) $dealItem->set('UF_CRM_1620297330', $departmentId); // Подразделение инициатора
            if (!empty($arrData['SOKRASCHENIYE-TRUDOZATRAT'])) {
                $formattedValue = str_replace(',', '.', $arrData['SOKRASCHENIYE-TRUDOZATRAT']);
                $dealItem->set('UF_CRM_1611753285416', $formattedValue); // Сокращение трудозатрат
                unset($formattedValue);
            }
            if (!empty($arrData['VEROYATNOST-NASTUPLENIYA-RISKA'])) {
                $formattedValue = str_replace(',', '.', $arrData['VEROYATNOST-NASTUPLENIYA-RISKA']);
                $dealItem->set('UF_CRM_1611764133038', $formattedValue); // Вероятность наступления риска %
                unset($formattedValue);
            }
            if (!empty($arrData['VEROYATNOST-POLUCHIT-SHTRAF'])) $dealItem->set('UF_CRM_PROPERTY_VEROYATNOST_POLUCHIT_SHTRAF_', $arrData['VEROYATNOST-POLUCHIT-SHTRAF']); // Вероятность получить штраф %
            if (!empty($arrData['PROCHIYE-RISKI'])) $dealItem->set('UF_CRM_1611764162692', $arrData['PROCHIYE-RISKI']);
            if (!empty($arrData['NEOBKHODIMO-TZ'])) {
                if ($arrData['NEOBKHODIMO-TZ'] == 'Да') {
                    $dealItem->set('UF_CRM_1612433919387', true); // Необходимо ТЗ?
                } else {
                    $dealItem->set('UF_CRM_1612433919387', false); // Необходимо ТЗ?
                }
            }
            if (!empty($arrData['FAKTICHESKIYE-TRUDOZATRATY-NA-PREDVARITELNUYU-OTSENKU-CHEL-CHAS'])) {
                $formattedValue = str_replace(',', '.', $arrData['FAKTICHESKIYE-TRUDOZATRATY-NA-PREDVARITELNUYU-OTSENKU-CHEL-CHAS']);
                $dealItem->set('UF_CRM_1614773735', $formattedValue); // Фактические трудозатраты на предварительную оценку (чел. час)
                unset($formattedValue);
            }
            if (!empty($arrData['PLANOVYYE-TRUDOZATRATY-NA-REALIZATSIYU-ZNI-SVOIMI-SILAMI-CHEL-CHAS'])) {
                $formattedValue = str_replace(',', '.', $arrData['PLANOVYYE-TRUDOZATRATY-NA-REALIZATSIYU-ZNI-SVOIMI-SILAMI-CHEL-CHAS']);
                $dealItem->set('UF_CRM_1612433850805', $formattedValue); // Плановые трудозатраты на реализацию ЗНИ своими силами, чел.час
                unset($formattedValue);
            }
            if (!empty($arrData['NEOBKHODIMOST-PRIVLECHENIYA-KONTRAGENTOV'])) {
                if ($arrData['NEOBKHODIMOST-PRIVLECHENIYA-KONTRAGENTOV'] == 'Да') {
                    $dealItem->set('UF_CRM_1618586717', true); // Необходимость привлечения контрагентов
                } else {
                    $dealItem->set('UF_CRM_1618586717', false); // Необходимость привлечения контрагентов
                }
            }
            if (!empty($arrData['SREDNYAYA-STAVKA-KONTRAGENTA'])) {
                $formattedValue = str_replace(',', '.', $arrData['SREDNYAYA-STAVKA-KONTRAGENTA']);
                $dealItem->set('UF_CRM_1614844725531', $formattedValue); // Средняя ставка контрагента
                unset($formattedValue);
            }
            if (!empty($arrData['NEOBKHODIMO-PRIVLEKAT-ARKHITEKTORA-IT-SISTEM'])) {
                if ($arrData['NEOBKHODIMO-PRIVLEKAT-ARKHITEKTORA-IT-SISTEM'] == 'Да') {
                    $dealItem->set('UF_CRM_1614841373599', true); // Необходимо привлекать архитектора ИТ систем?
                } else {
                    $dealItem->set('UF_CRM_1614841373599', false); // Необходимо привлекать архитектора ИТ систем?
                }
            }
            if (!empty($arrData['ITOGOVAYA-PLANOVAYA-STOIMOST-V-RUB-KONTRAGENT'])) {
                $formattedValue = str_replace(',', '.', $arrData['ITOGOVAYA-PLANOVAYA-STOIMOST-V-RUB-KONTRAGENT']);
                $dealItem->set('UF_CRM_1614845506300', $formattedValue); // Итоговая плановая стоимость в руб. (контрагент)
                unset($formattedValue);
            }
            if (!empty($arrData['REALIZATSIYA-S-POMOSCHYU-ROBOTIZATSII'])) {
                if ($arrData['REALIZATSIYA-S-POMOSCHYU-ROBOTIZATSII'] == 'Да') {
                    $dealItem->set('UF_CRM_1612434406859', true); // Реализация с помощью роботизации
                } else {
                    $dealItem->set('UF_CRM_1612434406859', false); // Реализация с помощью роботизации
                }
            }
            if (!empty($implementationDecisionId)) $dealItem->set('UF_CRM_1639476509195', $implementationDecisionId); // Решение по реализации ЗНИ
            if (!empty($arrData['SOKRASCHENIYE-TRUDOZATRAT-PO-RASCHETAM-HR-OTDELA'])) {
                $formattedValue = str_replace(',', '.', $arrData['SOKRASCHENIYE-TRUDOZATRAT-PO-RASCHETAM-HR-OTDELA']);
                $dealItem->set('UF_CRM_1612434525436', $formattedValue); // Сокращение трудозатрат по расчетам HR-отдела
                unset($formattedValue);
            }
            if (!empty($arrData['PLANOVIY-VYSVOBODIVSHIYSYA-FOT'])) $dealItem->set('UF_CRM_1612434542620', $arrData['PLANOVIY-VYSVOBODIVSHIYSYA-FOT']); // Плановый высвободившийся ФОТ
            if (!empty($arrData['VYGODA-PO-RASCHETAM-EKONOMISTOV'])) $dealItem->set('UF_CRM_1612434565819', $arrData['VYGODA-PO-RASCHETAM-EKONOMISTOV']); // Выгода по расчетам экономистов
            if (!empty($arrData['DOPOLNITELNAYA-INFORMATSIYA-K-RASCHETAM-VYGODY'])) $dealItem->set('UF_CRM_1612434576612', $arrData['DOPOLNITELNAYA-INFORMATSIYA-K-RASCHETAM-VYGODY']); // Дополнительная информация к расчетам выгоды
            if (!empty($arrData['MATEMATICHESKOYE-OZHIDANIYE-SHTRAFA-RUB'])) {
                $formattedValue = str_replace(',', '.', $arrData['MATEMATICHESKOYE-OZHIDANIYE-SHTRAFA-RUB']);
                $dealItem->set('UF_CRM_1618591126252', $formattedValue); // Математическое ожидание штрафа, руб.
                unset($formattedValue);
            }
            if (!empty($arrData['PROGNOZNYYE-ZATRATY-NA-REALIZATSIYU-PO-ITOGAM-NAPISANIYA-TZ'])) {
                $formattedValue = str_replace(',', '.', $arrData['PROGNOZNYYE-ZATRATY-NA-REALIZATSIYU-PO-ITOGAM-NAPISANIYA-TZ']);
                $dealItem->set('UF_CRM_1614774342', $formattedValue); // Прогнозные затраты на реализацию по итогам написания ТЗ
                unset($formattedValue);
            }
            if (!empty($arrData['NEOBKHODIMO-PRIVLEKAT-PODRYADCHIKA'])) {
                if ($arrData['NEOBKHODIMO-PRIVLEKAT-PODRYADCHIKA'] == 'Да') {
                    $dealItem->set('UF_CRM_1614774364', true); // Необходимо привлекать подрядчика
                } else {
                    $dealItem->set('UF_CRM_1614774364', false); // Необходимо привлекать подрядчика
                }
            }
            if (!empty($arrData['RESHENIYE-PK-TEKST'])) $dealItem->set('UF_CRM_1614774394', $arrData['RESHENIYE-PK-TEKST']); // Решение ПК (текст)
            if (!empty($arrData['FAKTICHESKIY-VYSVOBODIVSHIYSYA-FOT'])) $dealItem->set('UF_CRM_1612504885263', $arrData['FAKTICHESKIY-VYSVOBODIVSHIYSYA-FOT']); // Фактический высвободившийся ФОТ
            if (!empty($arrData['UKAZANIYE-FAKTICHESKOY-SUMMY-MINIMIZIROVANNYKH-RISKOV'])) {
                $formattedValue = str_replace(',', '.', $arrData['UKAZANIYE-FAKTICHESKOY-SUMMY-MINIMIZIROVANNYKH-RISKOV']);
                $dealItem->set('UF_CRM_1614774706', $formattedValue); // Указание фактической суммы минимизированных рисков
                unset($formattedValue);
            }
            if (!empty($arrData['FAKTICHESKIYE-TRUDOZATRATY-NA-REALIZATSIYU-ZNI'])) {
                $formattedValue = str_replace(',', '.', $arrData['FAKTICHESKIYE-TRUDOZATRATY-NA-REALIZATSIYU-ZNI']);
                $dealItem->set('UF_CRM_1612504919653', $formattedValue); // Фактические трудозатраты на реализацию ЗНИ
                unset($formattedValue);
            }
            if (!empty($arrData['FAKTICHESKAYA-STOIMOST-RABOT-PODRYADCHIKA'])) $dealItem->set('UF_CRM_1612504943796', $arrData['FAKTICHESKAYA-STOIMOST-RABOT-PODRYADCHIKA']); // Фактическая стоимость работ подрядчика
            if (!empty($arrData['FAKTICHESKIYE-TRUDOZATRATY-NA-RAZRABOTKU-TZ'])) {
                $formattedValue = str_replace(',', '.', $arrData['FAKTICHESKIYE-TRUDOZATRATY-NA-RAZRABOTKU-TZ']);
                $dealItem->set('UF_CRM_1612504969380', $formattedValue); // Фактические трудозатраты на разработку ТЗ
                unset($formattedValue);
            }
            $dealItem->setAssignedById($assignedById); // Ответственный
            if (!empty($arrData['SOKHRANENIYE-TRUDOZATRAT'])) {
                if ($arrData['SOKHRANENIYE-TRUDOZATRAT'] == 'Да') {
                    $dealItem->set('UF_CRM_1635133842625', true); // Сохранение трудозатрат
                } else {
                    $dealItem->set('UF_CRM_1635133842625', false); // Сохранение трудозатрат
                }
            }
            if ($arrData['ETO-VAZHNOYE-ZNI'] == 'Да') {
                $dealItem->set('UF_CRM_1669012327', true); // Это важное ЗНИ
            } elseif ($arrData['ETO-VAZHNOYE-ZNI'] == 'Нет') {
                $dealItem->set('UF_CRM_1669012327', false); // Это важное ЗНИ
            }
            if (!empty($arrData['DATA-IZMENENIYA-STADII'])) {
                try {
                    $objStageChangeDate = new Date($arrData['DATA-IZMENENIYA-STADII']);
                } catch (ObjectException $e) {
                    $intErrorsCount++;
                    echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату изменения стадии для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                    continue;
                }
                $dealItem->set('UF_CRM_1619119234599', $objStageChangeDate); // Дата изменения стадии
            }
            if (!empty($arrData['PLANOVAYA-DATA-ISPOLNENIYA'])) {
                try {
                    $objPlannedExecutionDate = new Date($arrData['PLANOVAYA-DATA-ISPOLNENIYA']);
                } catch (ObjectException $e) {
                    $intErrorsCount++;
                    echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать плановую дату исполнения для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                    continue;
                }
                $dealItem->set('UF_DATA_PLAN', $objPlannedExecutionDate); // Плановая дата исполнения по стадии
            }
            if (!empty($arrData['PLANIRUYEMAYA-DATA-OKONCHANIYA-RABOT-PO-ZNI'])) {
                try {
                    $objZNIPlannedCompletionDate = new Date($arrData['PLANIRUYEMAYA-DATA-OKONCHANIYA-RABOT-PO-ZNI']);
                } catch (ObjectException $e) {
                    $intErrorsCount++;
                    echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать плановую дату окончания работ для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                    continue;
                }
                $dealItem->set('UF_DATA_PLAN_FINISH', $objZNIPlannedCompletionDate); // Прогнозная дата окончания работ по ЗНИ
            }
            if (!empty($arrData['EK-YA-DENEG-PO-RASCHETAM-INITSIATORA-ZNI-RUB-MES'])) $dealItem->set('UF_CRM_1611753219852', $arrData['EK-YA-DENEG-PO-RASCHETAM-INITSIATORA-ZNI-RUB-MES']); // Экономия денежных средств по расчетам инициатора ЗНИ в руб. за месяц
            if (!empty($arrData['RISK-V-DENEZHNOM-VYRAZHENII-RUB-MES'])) {
                $formattedValue = str_replace(',', '.', $arrData['RISK-V-DENEZHNOM-VYRAZHENII-RUB-MES']);
                $dealItem->set('UF_CRM_1614773192', $formattedValue); // Риск в денежном выражении, руб. за месяц, заполняется только в случае отсутствия альтернативного ручного решения
                unset($formattedValue);
            }
            if (!empty($arrData['SUMMA-SHTRAFA-RUB-ZA-MESYATS'])) {
                $formattedValue = str_replace(',', '.', $arrData['SUMMA-SHTRAFA-RUB-ZA-MESYATS']);
                $dealItem->set('UF_CRM_1614773448', $formattedValue); // Сумма штрафа, руб. за месяц
                unset($formattedValue);
            }
            if (!empty($arrData['PLAN-TRUD-TY-NA-TZ-VKLYUCHAYA-FAKT-NA-PREDV-OTSENKU-CHEL-CHAS'])) {
                $formattedValue = str_replace(',', '.', $arrData['PLAN-TRUD-TY-NA-TZ-VKLYUCHAYA-FAKT-NA-PREDV-OTSENKU-CHEL-CHAS']);
                $dealItem->set('UF_CRM_1612434439363', $formattedValue); // Плановые трудозатраты на разработку ТЗ (включая фактические на предварительную оценку), чел.час
                unset($formattedValue);
            }
            if (!empty($arrData['PLAN-DOP-ZATRATY-NEOBKHODIMYYE-DLYA-REALIZATSII-ZNI-RUB'])) {
                $formattedValue = str_replace(',', '.', $arrData['PLAN-DOP-ZATRATY-NEOBKHODIMYYE-DLYA-REALIZATSII-ZNI-RUB']);
                $dealItem->set('UF_CRM_1612433873389', $formattedValue); // Плановые дополнительные затраты, необходимые для реализации ЗНИ, руб.
                unset($formattedValue);
            }
            if (!empty($arrData['PLANOVAYA-STOIMOST-RABOT-PODRYADCHIKA-RUB'])) $dealItem->set('UF_CRM_1612433889724', $arrData['PLANOVAYA-STOIMOST-RABOT-PODRYADCHIKA-RUB']); // Плановая стоимость работ подрядчика, руб.
            if (!empty($arrData['SOVOKUPNYYE-PLANOVYYE-ZATRATY-RUB'])) $dealItem->set('UF_CRM_1618586556737', $arrData['SOVOKUPNYYE-PLANOVYYE-ZATRATY-RUB']); // Совокупные плановые затраты, руб.
            if (!empty($arrData['PLAN-TRUD-TY-NA-REAL-YU-ZNI-S-POMOSCHYU-ROBOTIZATSII-CHEL-CHAS'])) {
                $formattedValue = str_replace(',', '.', $arrData['PLAN-TRUD-TY-NA-REAL-YU-ZNI-S-POMOSCHYU-ROBOTIZATSII-CHEL-CHAS']);
                $dealItem->set('UF_CRM_1612433973243', $formattedValue); // Плановые трудозатраты на реализацию ЗНИ с помощью роботизации (если есть возможность реализовать), чел.час
                unset($formattedValue);
            }
            if (!empty($arrData['PLAN-DOP-ZATRATY-NEOBKH-E-DLYA-REAL-ZNI-S-POM-ROBOT-RUB-MES'])) $dealItem->set('UF_CRM_1612434150102', $arrData['PLAN-DOP-ZATRATY-NEOBKH-E-DLYA-REAL-ZNI-S-POM-ROBOT-RUB-MES']); // Плановые дополнительные затраты, необходимые для реализации ЗНИ с помощью роботизации, руб. за месяц
            if (!empty($arrData['KRATK-OPISANIYE-OSOBENNOSTEY-REAL-TSII-ZNI-S-POMOSCHYU-ROBOTIZATSII'])) $dealItem->set('UF_CRM_1612434229433', $arrData['KRATK-OPISANIYE-OSOBENNOSTEY-REAL-TSII-ZNI-S-POMOSCHYU-ROBOTIZATSII']); // Краткое описание особенностей реализации ЗНИ с помощью роботизации
            if (!empty($arrData['FAKTICHESKAYA-VYGODA-RUB-ZA-MESYATS'])) $dealItem->set('UF_CRM_1612504841012', $arrData['FAKTICHESKAYA-VYGODA-RUB-ZA-MESYATS']); // Фактическая выгода, руб. за месяц
            if (!empty($arrData['FAKT-SOKRASCHENIYA-TRUDOZATRAT-CHEL-CHAS-ZA-MESYATS'])) {
                $formattedValue = str_replace(',', '.', $arrData['FAKT-SOKRASCHENIYA-TRUDOZATRAT-CHEL-CHAS-ZA-MESYATS']);
                $dealItem->set('UF_CRM_1612504876460', $formattedValue); // Факт сокращения трудозатрат, чел.час за месяц
                unset($formattedValue);
            }
            if (!empty($arrData['UKAZANIYE-FAKT-SUMMY-MINIMIZIROVANNYKH-SHTRAFOV-RUB-MES'])) {
                $formattedValue = str_replace(',', '.', $arrData['UKAZANIYE-FAKT-SUMMY-MINIMIZIROVANNYKH-SHTRAFOV-RUB-MES']);
                $dealItem->set('UF_CRM_1618602512812', $formattedValue); // Указание фактической суммы минимизированных штрафов, руб. за месяц
                unset($formattedValue);
            }
            if (!empty($arrData['FAKT-DOP-ZATRATY-NEOBKH-E-DLYA-REALIZATSII-ZNI'])) $dealItem->set('UF_CRM_1612504934501', $arrData['FAKT-DOP-ZATRATY-NEOBKH-E-DLYA-REALIZATSII-ZNI']); // Фактические дополнительные затраты, необходимые для реализации ЗНИ
        } catch (ArgumentException $e) {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось задать значение для поля. Строка № ' . $intLinesCount . '. ' . $e->getMessage() . PHP_EOL;
            continue;
        }
        $dealAddOperation = $dealFactory->getAddOperation($dealItem)->disableCheckAccess()->disableBizProc()->disableAutomation();
        $dealAddResult = $dealAddOperation->launch();
        if (!$dealAddResult->isSuccess()) {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось создать документ ЗНИ. Строка № ' . $intLinesCount . '.' . PHP_EOL;
        } else {
            $dealsCreated++;
            echo date('d-m-Y H:i:s') . '  |  Создан документ ЗНИ - ' . $dealItem->getId() . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
            $dealItem->setTitle('Документ ЗНИ - ' . $dealItem->getId());
            $dealUpdateOperation = $dealFactory->getUpdateOperation($dealItem)->disableCheckAccess()->disableBizProc()->disableAutomation();
            $dealUpdateResult = $dealUpdateOperation->launch();
            if (!$dealUpdateResult->isSuccess()) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось изменить документ ЗНИ - ' . $dealItem->getId() . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
            }
        }
    } else {
        echo date('d-m-Y H:i:s') . '  |  ЗНИ с идентификатором [' . $arrData['ID'] . '] уже существует. Строка № ' . $intLinesCount . '.' . PHP_EOL;
    }
}
echo '------------------------------' . PHP_EOL .
     'Загрузка завершена в ' . date('d-m-Y H:i:s') . '.' . PHP_EOL .
     'Всего прочитано строк: ' . $intLinesCount . '.' . PHP_EOL .
     'ЗНИ создано: ' . $dealsCreated . '.' . PHP_EOL .
     'Количество ошибок: ' . $intErrorsCount . '.' . PHP_EOL . PHP_EOL;

\CMain::FinalActions();