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
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Local\Integrations\Tools\CsvFiles\CsvFileService;
use Bitrix\Crm\StatusTable;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use Bitrix\Crm\CompanyTable;
use Bitrix\Main\UserTable;
use Bitrix\Iblock\ElementTable;

const ELS_ENTITY_ID = 136; // Идентификатор самрт-процесса ЕЛС (СП)
const THEMES_GROUP_LIST_ID = 54; // Идентификатор инфоблока "Группа тем"
const THEME_LIST_ID = 55; // Идентификатор инфоблока "Тема обращения"
global $DB;

$config = base64_decode($argv[1], true);
if ($config === false) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось декодировать поступившую конфигурацию.' . PHP_EOL);
$configSet = json_decode($config, true);

if (empty($configSet['PART_FILE'])) exit(date('d-m-Y H:i:s') . '  |  Ошибка! В поступившей конфигурации пустой [PART_FILE].' . PHP_EOL);

if (empty($configSet['CSV_FILE_HEADERS'])) exit(date('d-m-Y H:i:s') . '  |  Ошибка! В поступившей конфигурации пустой [CSV_FILE_HEADERS].' . PHP_EOL);

try {
    if (!Loader::includeModule('crm')) exit(date('d-m-Y H:i:s') . '  |  Не удалось подклчюить модуль "crm".');
    if (!Loader::includeModule('iblock')) exit(date('d-m-Y H:i:s') . '  |  Не удалось подклчюить модуль "iblock".');
} catch (LoaderException $e) {
    exit(date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL);
}

echo 'Время начала: ' . date('d-m-Y H:i:s') . '.' . PHP_EOL;

$csvFileService = new CsvFileService();

// Получение Factory сделки
$dealFactory = Container::getInstance()->getFactory(CCrmOwnerType::Deal);
if (empty($dealFactory)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить Factory сделки.');

// Получение всех компаний в CRM.
echo date('d-m-Y H:i:s') . '  |  Получение всех объектов в CRM...' . PHP_EOL;
try {
    $objCompanies = CompanyTable::getList([
        'select' => [
            'ID',
            'UF_CRM_1614705167584', // Код услуги
            'UF_CRM_1614707290191', // № договора
        ]
    ]);
} catch (ObjectPropertyException|ArgumentException|SystemException $e) {
    exit(date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL);
}
$arrCompanies = [];
foreach ($objCompanies as $objCompany) {
    $arrCompanies[$objCompany['ID']] = [
        'UF_CRM_1614705167584' => $objCompany['UF_CRM_1614705167584'], // Код услуги
        'UF_CRM_1614707290191' => $objCompany['UF_CRM_1614707290191'], // № договора
    ];
}
unset($objCompanies, $objCompany);
if (empty($arrCompanies)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить список объектов.');
echo date('d-m-Y H:i:s') . '  |  Все объекты CRM получены.' . PHP_EOL;

// Получение всех ЕЛС (СП)
echo date('d-m-Y H:i:s') . '  |  Получение всех ЕЛС (СП)...' . PHP_EOL;
$objELSs = $DB->Query("SELECT ID, TITLE FROM b_crm_dynamic_items_136");
$arrELSs = [];
while ($arrELS = $objELSs->Fetch()) {
    $arrELSs[$arrELS['ID']] = $arrELS['TITLE'];
}
unset($objELSs, $arrELS);
if (empty($arrELSs)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить список ЕЛС-ов.' . PHP_EOL);
echo date('d-m-Y H:i:s') . '  |  Все ЕЛС (СП) получены.' . PHP_EOL;

// Получение списка источников
echo date('d-m-Y H:i:s') . '  |  Получение списка источников CRM...' . PHP_EOL;
try {
    $objSources = StatusTable::getList(['filter' => ['=ENTITY_ID' => 'SOURCE'], 'select' => ['STATUS_ID', 'NAME']]);
} catch (ObjectPropertyException|ArgumentException|SystemException $e) {
    exit(date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL);
}
$arrSources = [];
foreach ($objSources as $objSource) {
    $arrSources[$objSource['STATUS_ID']] = $objSource['NAME'];
}
unset($objSources, $objSource);
if (empty($arrSources)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить список источников.');
echo date('d-m-Y H:i:s') . '  |  Список источников CRM получен.' . PHP_EOL;

// Получение всех групп тем
echo date('d-m-Y H:i:s') . '  |  Получение всех групп тем...' . PHP_EOL;
try {
    $objThemesGroups = ElementTable::getList(['filter' => ['IBLOCK_ID' => THEMES_GROUP_LIST_ID], 'select' => ['ID', 'NAME']]);
} catch (ObjectPropertyException|ArgumentException|SystemException $e) {
    exit(date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL);
}
$arrThemesGroups = [];
foreach ($objThemesGroups as $objThemesGroup) {
    $arrThemesGroups[$objThemesGroup['ID']] = $objThemesGroup['NAME'];
}
unset($objThemesGroups, $objThemesGroup);
if (empty($arrThemesGroups)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить список групп тем.');
echo date('d-m-Y H:i:s') . '  |  Все группы тем получены.' . PHP_EOL;

// Получение всех тем обращений
echo date('d-m-Y H:i:s') . '  |  Получение всех тем обращений...' . PHP_EOL;
try {
    $objThemes = ElementTable::getList(['filter' => ['IBLOCK_ID' => THEME_LIST_ID], 'select' => ['ID', 'NAME']]);
} catch (ObjectPropertyException|ArgumentException|SystemException $e) {
    exit(date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL);
}
$arrThemes = [];
foreach ($objThemes as $objTheme) {
    $arrThemes[$objTheme['ID']] = $objTheme['NAME'];
}
unset($objThemes, $objTheme);
if (empty($arrThemes)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить список тем обращений.');
echo date('d-m-Y H:i:s') . '  |  Все темы обращений получены.' . PHP_EOL;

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

// Получение всех типов операторов
echo date('d-m-Y H:i:s') . '  |  Получение всех типов операторов...' . PHP_EOL;
$objOperatorTypes = CUserFieldEnum::GetList(['ID' => 'ASC'], ['USER_FIELD_ID' => 2199]);
$arrOperatorTypes = [];
while ($arrOperatorType = $objOperatorTypes->Fetch()) {
    $arrOperatorTypes[$arrOperatorType['ID']] = $arrOperatorType['VALUE'];
}
unset($objOperatorTypes, $arrOperatorType);
if (empty($arrOperatorTypes)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить список типов операторов.');
echo date('d-m-Y H:i:s') . '  |  Все типы операторов получены.' . PHP_EOL;

// Получение всех кодов услуг
echo date('d-m-Y H:i:s') . '  |  Получение всех кодов услуг...' . PHP_EOL;
$objServiceCodes = CUserFieldEnum::GetList(['ID' => 'ASC'], ['USER_FIELD_ID' => 284]);
$arrServiceCodes = [];
while ($arrServiceCode = $objServiceCodes->Fetch()) {
    $arrServiceCodes[$arrServiceCode['ID']] = $arrServiceCode['VALUE'];
}
unset($objServiceCodes, $arrServiceCode);
if (empty($arrServiceCodes)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить список кодов услуг.');
echo date('d-m-Y H:i:s') . '  |  Все коды услуг получены.' . PHP_EOL;

$intLinesCount = 0;
$dealsCreated = 0;
$intErrorsCount = 0;
$columns = [];
echo date('d-m-Y H:i:s') . '  |  Загрузка обращений...' . PHP_EOL;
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


    if (empty($arrData['NOMER-OBRASCHENIYA'])) {
        echo date('d-m-Y H:i:s') . '  |  Ошибка! Пустое значение в столбце "Номер обращения". Строка № ' . $intLinesCount . '.' . PHP_EOL;
        continue;
    }

    if (empty($DB->Query("
    (
    SELECT ID 
    FROM b_crm_deal 
    WHERE (b_crm_deal.ID = " . $arrData['NOMER-OBRASCHENIYA'] . ") AND (DATE(b_crm_deal.DATE_CREATE) <= '2025-01-08'))
    UNION
    (
    SELECT VALUE_ID 
    FROM b_uts_crm_deal 
    WHERE b_uts_crm_deal.UF_CRM_1737433252 = " . $arrData['NOMER-OBRASCHENIYA'] . "
    )")->Fetch())) {
        if (!empty($arrData['KOD-USLUGI'])) {
            $intServiceCodeId = array_search($arrData['KOD-USLUGI'], $arrServiceCodes);
            if (empty($intServiceCodeId)) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти код услуги [' . $arrData['KOD-USLUGI'] . ']. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        } else {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Пустое значение в столбце "Код услуги". Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }

        if (!empty($arrData['LITSEVOY-SCHYOT'])) {
            $intCompanyId = array_search([
                'UF_CRM_1614705167584' => $intServiceCodeId, // Код услуги
                'UF_CRM_1614707290191' => $arrData['LITSEVOY-SCHYOT'] // № договора
            ], $arrCompanies);
            unset($intServiceCodeId);
            if (empty($intCompanyId)) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти объект [' . $arrData['LITSEVOY-SCHYOT'] . ']. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        } else {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Пустое значение в столбце "Лицевой счёт". Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }

        if (!empty($arrData['OBYEKT-ELS'])) {
            $intELSId = array_search($arrData['OBYEKT-ELS'], $arrELSs);
            if (empty($intELSId)) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти ЕЛС (СП) [' . $arrData['OBYEKT-ELS'] . ']. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        if (!empty($arrData['ISTOCHNIK-OBRASCHENIYA'])) {
            $intSourceId = array_search($arrData['ISTOCHNIK-OBRASCHENIYA'], $arrSources);
            if (empty($intSourceId)) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти канал связи [' . $arrData['ISTOCHNIK-OBRASCHENIYA'] . ']. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        } else {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Пустое значение в столбце "Источник обращения". Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }

        if (!empty($arrData['GRUPPA-TEM'])) {
            $intThemeGroupId = array_search($arrData['GRUPPA-TEM'], $arrThemesGroups);
            if (empty($intThemeGroupId)) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти группу тем [' . $arrData['GRUPPA-TEM'] . ']. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        } else {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Пустое значение в столбце "Группа тем**". Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }

        if (!empty($arrData['TEMA-OBRASCHENIYA'])) {
            $intThemeId = array_search($arrData['TEMA-OBRASCHENIYA'], $arrThemes);
            if (empty($intThemeId)) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти тему [' . $arrData['TEMA-OBRASCHENIYA'] . ']. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        } else {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Пустое значение в столбце "Тема обращения**". Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }

        if (!empty($arrData['TIP-OPERATORA'])) {
            $intOperatorTypeId = array_search($arrData['TIP-OPERATORA'], $arrOperatorTypes);
            if (empty($intOperatorTypeId)) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти тип оператора [' . $arrData['TIP-OPERATORA'] . ']. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        if (!empty($arrData['REGISTRATOR-OTVETSTVENNIY'])) {
            $intUserId = array_search($arrData['REGISTRATOR-OTVETSTVENNIY'], $arrUsers);
            if (empty($intUserId)) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти ответственного [' . $arrData['REGISTRATOR-OTVETSTVENNIY'] . ']. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        } else {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Пустое значение в столбце "Регистратор/Ответственный". Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }

        $dealItem = $dealFactory->createItem();

        $dealItem->setCategoryId(0); // Воронка
        $dealItem->setTitle('Обращение #' . $arrData['NOMER-OBRASCHENIYA']); // Название

        $dealItem->setAssignedById($intUserId); // Ответственный
        unset($intUserId);

        $dealItem->setSourceId($intSourceId); // Источник
        unset($intSourceId);

        $dealItem->setBegindate($arrData['DATA-OBRASCHENIYA-POTREBITELEM']); // Дата начала

        $dealItem->setCompanyId($intCompanyId); // Компания
        unset($intCompanyId);

        try {
            $dealItem->set('UF_CRM_1737433252', $arrData['NOMER-OBRASCHENIYA']); // Старый идентификатор

            $dealItem->set('UF_CRM_GROUP_THEME', $intThemeGroupId); // Группа тем**
            unset($intThemeGroupId);

            $dealItem->set('UF_CRM_THEME_OBRASHCHENIYA', $intThemeId); // Тема обращения**
            unset($intThemeId);

            if (!empty($arrData['NOMER-OBRASCHENIYA-V-AVELANA'])) {
                $dealItem->set('UF_CRM_DEAL_CASCANA_ID', $arrData['NOMER-OBRASCHENIYA-V-AVELANA']); // Номер обращения в CASCANA
            }

            if (!empty($arrData['DOPOLNITELNYYE-TEMY-OBRASCHENIY'])) {
                $dealItem->set('UF_DEAL_ADDITIONAL_THEMES_LIST', $arrData['DOPOLNITELNYYE-TEMY-OBRASCHENIY']); // Дополнительные темы обращений
            }

            if (!empty($intOperatorTypeId)) {
                $dealItem->set('UF_CRM_DEAL_TIP_OPERATORA', $intOperatorTypeId); // Тип оператора
                unset($intOperatorTypeId);
            }
            if (!empty($arrData['ADRES'])) $dealItem->set('UF_CRM_1614588736293', $arrData['ADRES']); // Адрес
            $dealItem->set('UF_CRM_1615483178917', $arrData['KOD-USLUGI']); // Код услуги
            $dealItem->set('UF_CRM_1614588720886', $arrData['LITSEVOY-SCHYOT']); // Лицевой счет / договор
            if (!empty($arrData['OPISANIYE-ZADACHI-DLYA-BEKOFISA'])) $dealItem->set('UF_CRM_1615535331993', $arrData['OPISANIYE-ZADACHI-DLYA-BEKOFISA']); // Описание задачи для БэкОфиса
            if (!empty($arrData['OTVET-OPERATORA'])) $dealItem->set('UF_CRM_1613758972533', $arrData['OTVET-OPERATORA']); // Ответ оператора
            if (!empty($arrData['TELEFON-KLIYENTA'])) $dealItem->set('UF_CRM_1616509023760', $arrData['TELEFON-KLIYENTA']); // Телефон клиента

            if ($arrData['POVTORNOYE-OBRASCHENIYE'] == 'Да') {
                $dealItem->set('UF_CRM_1661752685756', true); // Повторное обращение
            } else {
                $dealItem->set('UF_CRM_1661752685756', false); // Повторное обращение
            }

            if (!empty($arrData['EMAIL-KLIYENTA'])) $dealItem->set('UF_CRM_1616747432915', $arrData['EMAIL-KLIYENTA']); // Email клиента

            if (!empty($arrData['E-MAIL-KLIYENTA-S-IP'])) $dealItem->set('UF_CRM_1635254420', $arrData['E-MAIL-KLIYENTA-S-IP']); // E-mail клиента (с ИП)

            if (!empty($arrData['DATA-POSTANOVKI-ZADACHI-V-BEKOFIS'])) $dealItem->set('UF_CRM_1616697860109', $arrData['DATA-POSTANOVKI-ZADACHI-V-BEKOFIS']); // Дата создания задачи в Бэк-офис

            if (!empty($intELSId)) {
                $dealItem->set('PARENT_ID_' . ELS_ENTITY_ID, $intELSId); // ЕЛС (СП)
                unset($intELSId);
            }

        } catch (ArgumentException $e) {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось задать значение для поля. Строка № ' . $intLinesCount . '. ' . $e->getMessage() . PHP_EOL;
            continue;
        }

        $dealAddOperation = $dealFactory->getAddOperation($dealItem)->disableCheckAccess();
        $dealAddResult = $dealAddOperation->launch();

        if (!$dealAddResult->isSuccess()) {
            $intErrorsCount++;
            $strErrorMessages = '';
            foreach ($dealAddResult->getErrorMessages() as $strErrorMessage) {
                $strErrorMessages .= $strErrorMessage . PHP_EOL;
            }
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось создать обращение. Строка № ' . $intLinesCount . '. Текст ошибки: ' . $strErrorMessages;
        } else {
            $dealsCreated++;
            echo date('d-m-Y H:i:s') . '  |  Создано обращение [' . $dealItem->getId() . '], старый идентификатор [' . $arrData['NOMER-OBRASCHENIYA'] . ']. Строка № ' . $intLinesCount . '.' . PHP_EOL;
            $dealItem->setTitle('Обращение #' . $dealItem->getId());
            $dealItem->setStageId('WON');
            $dealUpdateOperation = $dealFactory->getUpdateOperation($dealItem)->disableCheckAccess()->disableBizProc()->disableAutomation();
            $dealUpdateResult = $dealUpdateOperation->launch();
            if (!$dealUpdateResult->isSuccess()) {
                $intErrorsCount++;
                $strErrorMessages = '';
                foreach ($dealUpdateResult->getErrorMessages() as $strErrorMessage) {
                    $strErrorMessages .= $strErrorMessage . PHP_EOL;
                }
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось изменить обращение #' . $dealItem->getId() . '. Строка № ' . $intLinesCount . '. Текст ошибки: ' . $strErrorMessages;
            }
        }
    } else {
        echo date('d-m-Y H:i:s') . '  |  Сделка с идентификатором [' . $arrData['NOMER-OBRASCHENIYA'] . '] уже существует. Строка № ' . $intLinesCount . '.' . PHP_EOL;
    }
}
echo 'Загрузка завершена в ' . date('d-m-Y H:i:s') . '.' . PHP_EOL .
    'Всего прочитано строк: ' . $intLinesCount . '.' . PHP_EOL .
    'Обращений создано: ' . $dealsCreated . '.' . PHP_EOL .
    'Количество ошибок: ' . $intErrorsCount . '.' . PHP_EOL;

\CMain::FinalActions();