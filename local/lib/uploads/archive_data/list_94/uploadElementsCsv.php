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
    if (!Loader::includeModule('iblock')) exit(date('d-m-Y H:i:s') . '  |  Не удалось подклчюить модуль iblock');
} catch (LoaderException $e) {
    exit(date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL);
}

echo 'Время начала: ' . date('d-m-Y H:i:s') . '.' . PHP_EOL;

$csvFileService = new CsvFileService();

// Полуение значений свойства "Содержание"
echo date('d-m-Y H:i:s') . '  |  Полуение значений свойства "Содержание"...' . PHP_EOL;
$objPropertyEnums = CIBlockPropertyEnum::GetList(['ID' => 'ASC'], ['PROPERTY_ID' => 347]);
$arrProperty347Enums = [];
while($arrEnumFields = $objPropertyEnums->GetNext()) {
    $arrProperty347Enums[$arrEnumFields['ID']] = $arrEnumFields['VALUE'];
}
unset($objPropertyEnums, $arrEnumFields);
if (empty($arrProperty347Enums)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить значения свойства "Содержание".');
echo date('d-m-Y H:i:s') . '  |  Все значения свойства "Содержание" получены.' . PHP_EOL;

// Полуение значений свойства "Не отображать на карте"
echo date('d-m-Y H:i:s') . '  |  Полуение значений свойства "Не отображать на карте"...' . PHP_EOL;
$objPropertyEnums = CIBlockPropertyEnum::GetList(['ID' => 'ASC'], ['PROPERTY_ID' => 458]);
$arrProperty458Enums = [];
while($arrEnumFields = $objPropertyEnums->GetNext()) {
    $arrProperty458Enums[$arrEnumFields['ID']] = $arrEnumFields['VALUE'];
}
unset($objPropertyEnums, $arrEnumFields);
if (empty($arrProperty458Enums)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить значения свойства "Не отображать на карте".');
echo date('d-m-Y H:i:s') . '  |  Все значения свойства "Не отображать на карте" получены.' . PHP_EOL;

// Полуение значений свойства "Намеченные мероприятия согласно акту"
echo date('d-m-Y H:i:s') . '  |  Полуение значений свойства "Намеченные мероприятия согласно акту"...' . PHP_EOL;
$objPropertyEnums = CIBlockPropertyEnum::GetList(['ID' => 'ASC'], ['PROPERTY_ID' => 354]);
$arrProperty354Enums = [];
while($arrEnumFields = $objPropertyEnums->GetNext()) {
    $arrProperty354Enums[$arrEnumFields['ID']] = $arrEnumFields['VALUE'];
}
unset($objPropertyEnums, $arrEnumFields);
if (empty($arrProperty354Enums)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить значения свойства "Намеченные мероприятия согласно акту".');
echo date('d-m-Y H:i:s') . '  |  Все значения свойства "Намеченные мероприятия согласно акту.' . PHP_EOL;

// Полуение значений свойства "Отметка о выполнении мероприятий"
echo date('d-m-Y H:i:s') . '  |  Полуение значений свойства "Отметка о выполнении мероприятий"...' . PHP_EOL;
$objPropertyEnums = CIBlockPropertyEnum::GetList(['ID' => 'ASC'], ['PROPERTY_ID' => 357]);
$arrProperty357Enums = [];
while($arrEnumFields = $objPropertyEnums->GetNext()) {
    $arrProperty357Enums[$arrEnumFields['ID']] = $arrEnumFields['VALUE'];
}
unset($objPropertyEnums, $arrEnumFields);
if (empty($arrProperty357Enums)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить значения свойства "Отметка о выполнении мероприятий".');
echo date('d-m-Y H:i:s') . '  |  Все значения свойства "Отметка о выполнении мероприятий.' . PHP_EOL;

// Полуение значений свойства "Данные по загрузке в ГИС ЖКХ информации (для потребителей ком. услуги по электроснабжению)"
echo date('d-m-Y H:i:s') . '  |  Полуение значений свойства "Данные по загрузке в ГИС ЖКХ информации (для потребителей ком. услуги по электроснабжению)"...' . PHP_EOL;
$objPropertyEnums = CIBlockPropertyEnum::GetList(['ID' => 'ASC'], ['PROPERTY_ID' => 359]);
$arrProperty359Enums = [];
while($arrEnumFields = $objPropertyEnums->GetNext()) {
    $arrProperty359Enums[$arrEnumFields['ID']] = $arrEnumFields['VALUE'];
}
unset($objPropertyEnums, $arrEnumFields);
if (empty($arrProperty359Enums)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить значения свойства "Данные по загрузке в ГИС ЖКХ информации (для потребителей ком. услуги по электроснабжению)".');
echo date('d-m-Y H:i:s') . '  |  Все значения свойства "Данные по загрузке в ГИС ЖКХ информации (для потребителей ком. услуги по электроснабжению)".' . PHP_EOL;

// Полуение значений свойства "Отделение"
echo date('d-m-Y H:i:s') . '  |  Полуение значений свойства "Отделение"...' . PHP_EOL;
$objPropertyEnums = CIBlockPropertyEnum::GetList(['ID' => 'ASC'], ['PROPERTY_ID' => 386]);
$arrProperty386Enums = [];
while($arrEnumFields = $objPropertyEnums->GetNext()) {
    $arrProperty386Enums[$arrEnumFields['ID']] = $arrEnumFields['VALUE'];
}
unset($objPropertyEnums, $arrEnumFields);
if (empty($arrProperty386Enums)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить значения свойства "Отделение".');
echo date('d-m-Y H:i:s') . '  |  Все значения свойства "Отделение".' . PHP_EOL;

// Полуение значений свойства "Требует внимания"
echo date('d-m-Y H:i:s') . '  |  Полуение значений свойства "Требует внимания"...' . PHP_EOL;
$objPropertyEnums = CIBlockPropertyEnum::GetList(['ID' => 'ASC'], ['PROPERTY_ID' => 472]);
$arrProperty472Enums = [];
while($arrEnumFields = $objPropertyEnums->GetNext()) {
    $arrProperty472Enums[$arrEnumFields['ID']] = $arrEnumFields['VALUE'];
}
unset($objPropertyEnums, $arrEnumFields);
if (empty($arrProperty472Enums)) exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось получить значения свойства "Требует внимания".');
echo date('d-m-Y H:i:s') . '  |  Все значения свойства "Требует внимания".' . PHP_EOL;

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
$intElementsCreated = 0;
$intErrorsCount = 0;
$columns = [];
echo date('d-m-Y H:i:s') . '  |  Старт загрузки элементов в журнал претензий...' . PHP_EOL;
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

    if (empty($arrData['P-P'])) {
        $intErrorsCount++;
        echo date('d-m-Y H:i:s') . '  |  Ошибка! Пустое значение в столбце "№ п/п". Строка № ' . $intLinesCount . '.' . PHP_EOL;
        continue;
    }

    if (!empty($arrData['SODERZHANIYE']) && $arrData['SODERZHANIYE'] != '(не установлено)') {
        $intContentId = array_search($arrData['SODERZHANIYE'], $arrProperty347Enums);
        if (empty($intContentId)) {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти значение для свойства "Содержание": ' . $arrData['SODERZHANIYE'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }
    }

    if (!empty($arrData['NE-OTOBRAZHAT-NA-KARTE']) && $arrData['NE-OTOBRAZHAT-NA-KARTE'] != '(не установлено)') {
        $intProperty458ValueId = array_search($arrData['NE-OTOBRAZHAT-NA-KARTE'], $arrProperty458Enums);
        if (empty($intProperty458ValueId)) {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти значение для свойства "Не отображать на карте": ' . $arrData['NE-OTOBRAZHAT-NA-KARTE'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }
    }

    if (!empty($arrData['NAMECHENNYYE-MEROPRIYATIYA-SOGLASNO-AKTU']) && $arrData['NAMECHENNYYE-MEROPRIYATIYA-SOGLASNO-AKTU'] != '(не установлено)') {
        $intProperty354ValueId = array_search($arrData['NAMECHENNYYE-MEROPRIYATIYA-SOGLASNO-AKTU'], $arrProperty354Enums);
        if (empty($intProperty354ValueId)) {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти значение для свойства "Намеченные мероприятия согласно акту": ' . $arrData['NAMECHENNYYE-MEROPRIYATIYA-SOGLASNO-AKTU'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }
    }

    if (!empty($arrData['OTMETKA-O-VYPOLNENII-MEROPRIYATIY']) && $arrData['OTMETKA-O-VYPOLNENII-MEROPRIYATIY'] != '(не установлено)') {
        $intProperty357ValueId = array_search($arrData['OTMETKA-O-VYPOLNENII-MEROPRIYATIY'], $arrProperty357Enums);
        if (empty($intProperty357ValueId)) {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти значение для свойства "Отметка о выполнении мероприятий": ' . $arrData['OTMETKA-O-VYPOLNENII-MEROPRIYATIY'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }
    }

    if (!empty($arrData['DANNYYE-PO-ZAGRUZKE-V-GIS-ZHKKH-INFORMATSII-DLYA-POTREBITELEY-KOM-USLUGI-PO-ELEKTROSNABZHENIYU']) && $arrData['DANNYYE-PO-ZAGRUZKE-V-GIS-ZHKKH-INFORMATSII-DLYA-POTREBITELEY-KOM-USLUGI-PO-ELEKTROSNABZHENIYU'] != '(не установлено)') {
        $intProperty359ValueId = array_search($arrData['DANNYYE-PO-ZAGRUZKE-V-GIS-ZHKKH-INFORMATSII-DLYA-POTREBITELEY-KOM-USLUGI-PO-ELEKTROSNABZHENIYU'], $arrProperty359Enums);
        if (empty($intProperty359ValueId)) {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти значение для свойства "Данные по загрузке в ГИС ЖКХ информации (для потребителей ком. услуги по электроснабжению)": ' . $arrData['DANNYYE-PO-ZAGRUZKE-V-GIS-ZHKKH-INFORMATSII-DLYA-POTREBITELEY-KOM-USLUGI-PO-ELEKTROSNABZHENIYU'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }
    }

    if (!empty($arrData['OTDELENIYE']) && $arrData['OTDELENIYE'] != '(не установлено)') {
        $intProperty386ValueId = array_search($arrData['OTDELENIYE'], $arrProperty386Enums);
        if (empty($intProperty386ValueId)) {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти значение для свойства "Отделение": ' . $arrData['OTDELENIYE'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }
    }

    if (!empty($arrData['KEM-SOZDAN'])) {
        $intCreatedBy = array_search($arrData['KEM-SOZDAN'], $arrUsers);
        if (empty($intCreatedBy)) {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти создателя элемента: ' . $arrData['KEM-SOZDAN'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }
    }

    if (!empty($arrData['TREBUYET-VNIMANIYA']) && $arrData['TREBUYET-VNIMANIYA'] != '(не установлено)') {
        $intProperty472ValueId = array_search($arrData['TREBUYET-VNIMANIYA'], $arrProperty472Enums);
        if (empty($intProperty472ValueId)) {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти значение для свойства "Требует внимания": ' . $arrData['TREBUYET-VNIMANIYA'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }
    }

    if (!empty($arrData['KEM-IZMENEN'])) {
        $intModifiedBy = array_search($arrData['KEM-IZMENEN'], $arrUsers);
        if (empty($intModifiedBy)) {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось найти редактора элемента: ' . $arrData['KEM-IZMENEN'] . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
            continue;
        }
    }

    if (empty(CIBlockElement::GetList(
        ['ID' => 'ASC'],
        ['IBLOCK_ID' => 94, ['LOGIC' => 'OR', 'PROPERTY_504' => $arrData['P-P'], ['ID' => $arrData['P-P'], '<=DATE_CREATE' => '10.01.2025']]],
        false,
        false,
        ['ID']
    )->Fetch())) {
        $arrPropertyValues = [];

        // Старый идентификатор
        $arrPropertyValues[504] = $arrData['P-P'];

        if (!empty($arrData['NOMER-OBRASCHENIYA-V-BITRIKS24-SED'])) {
            $arrPropertyValues[370] = $arrData['NOMER-OBRASCHENIYA-V-BITRIKS24-SED'];
        }
        if (!empty($arrData['NASELENNIY-PUNKT'])) {
            $arrPropertyValues[339] = $arrData['NASELENNIY-PUNKT'];
        }
        if (!empty($arrData['ADRES'])) {
            $arrPropertyValues[341] = $arrData['ADRES'];
        }
        if (!empty($arrData['DANNYYE-OBRATIVSHEGOSYA-LITSA'])) {
            $arrPropertyValues[340] = $arrData['DANNYYE-OBRATIVSHEGOSYA-LITSA'];
        }
        if (!empty($arrData['SOKRASCHENNYYE-INITSIALY-POTREBITELYA'])) {
            $arrPropertyValues[361] = $arrData['SOKRASCHENNYYE-INITSIALY-POTREBITELYA'];
        }
        if (!empty($arrData['DOGOVORA-ENERGOSNABZHENIYA-LITSEVOGO-SCHETA'])) {
            $arrPropertyValues[343] = $arrData['DOGOVORA-ENERGOSNABZHENIYA-LITSEVOGO-SCHETA'];
        }
        if (!empty($arrData['DATA-POSTUPLENIYA-V-UES'])) {
            try {
                $arrPropertyValues[344] = (new Date($arrData['DATA-POSTUPLENIYA-V-UES']));
            } catch (ObjectException $e) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату поступления в УЭС для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }
        if (!empty($intContentId)) {
            $arrPropertyValues[347] = $intContentId;
            unset($intContentId);
        }

        // Не отображать на карте
        if (!empty($intProperty458ValueId)) {
            $arrPropertyValues[458] = $intProperty458ValueId;
            unset($intProperty458ValueId);
        }

        // Наименование сетевой организации
        if (!empty($arrData['NAIMENOVANIYE-SETEVOY-ORGANIZATSII'])) {
            $arrPropertyValues[348] = $arrData['NAIMENOVANIYE-SETEVOY-ORGANIZATSII'];
        }

        // Дата поступления на исполнение в ИС Энергоучёт
        if (!empty($arrData['DATA-POSTUPLENIYA-NA-ISPOLNENIYE-V-IS-ENERGOUCHYOT'])) {
            try {
                $arrPropertyValues[346] = (new Date($arrData['DATA-POSTUPLENIYA-NA-ISPOLNENIYE-V-IS-ENERGOUCHYOT']));
            } catch (ObjectException $e) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату поступления на исполнение в ИС Энергоучёт для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        // Обращение в сетевую организацию о соблюдении ГОСТ
        if (!empty($arrData['OBRASCHENIYE-V-SETEVUYU-ORGANIZATSIYU-O-SOBLYUDENII-GOST'])) {
            try {
                $arrPropertyValues[476] = (new Date($arrData['OBRASCHENIYE-V-SETEVUYU-ORGANIZATSIYU-O-SOBLYUDENII-GOST']));
            } catch (ObjectException $e) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату обращения в сетевую организацию о соблюдении ГОСТ для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        // № приказа комиссии
        if (!empty($arrData['PRIKAZA-KOMISSII'])) {
            $arrPropertyValues[349] = $arrData['PRIKAZA-KOMISSII'];
        }

        // Дата ответа заявителю о создании комиссии
        if (!empty($arrData['DATA-OTVETA-ZAYAVITELYU-O-SOZDANII-KOMISSII'])) {
            try {
                $arrPropertyValues[350] = (new Date($arrData['DATA-OTVETA-ZAYAVITELYU-O-SOZDANII-KOMISSII']));
            } catch (ObjectException $e) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату ответа заявителю о создании комиссии для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        // Исходящий номер письма ООО «Уралэнергосбыт»
        if (!empty($arrData['ISKHODYASCHIY-NOMER-PISMA-OOO-URALENERGOSBYT'])) {
            $arrPropertyValues[459] = $arrData['ISKHODYASCHIY-NOMER-PISMA-OOO-URALENERGOSBYT'];
        }

        // № акта обследования
        if (!empty($arrData['AKTA-OBSLEDOVANIYA'])) {
            $arrPropertyValues[351] = $arrData['AKTA-OBSLEDOVANIYA'];
        }

        // Дата акта обследования
        if (!empty($arrData['DATA-AKTA-OBSLEDOVANIYA'])) {
            try {
                $arrPropertyValues[352] = (new Date($arrData['DATA-AKTA-OBSLEDOVANIYA']));
            } catch (ObjectException $e) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату акта обследования для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        // Результат обследования
        if (!empty($arrData['REZULTAT-OBSLEDOVANIYA'])) {
            $arrPropertyValues[378] = $arrData['REZULTAT-OBSLEDOVANIYA'];
        }

        // Фактическая мощность из замера ООО «Уралэнергосбыт»
        if (!empty($arrData['FAKTICHESKAYA-MOSCHNOST-IZ-ZAMERA-OOO-URALENERGOSBYT'])) {
            $arrPropertyValues[460] = $arrData['FAKTICHESKAYA-MOSCHNOST-IZ-ZAMERA-OOO-URALENERGOSBYT'];
        }

        // Намеченные мероприятия согласно акту
        if (!empty($intProperty354ValueId)) {
            $arrPropertyValues[354] = $intProperty354ValueId;
            unset($intProperty354ValueId);
        }

        // Срок выполнения мероприятий
        if (!empty($arrData['SROK-VYPOLNENIYA-MEROPRIYATIY'])) {
            try {
                $arrPropertyValues[356] = (new Date($arrData['SROK-VYPOLNENIYA-MEROPRIYATIY']));
            } catch (ObjectException $e) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату срока выполнения мероприятий для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        // Отметка о выполнении мероприятий
        if (!empty($intProperty357ValueId)) {
            $arrPropertyValues[357] = $intProperty357ValueId;
            unset($intProperty357ValueId);
        }

        // Дальнейшие действия при невыполнении мероприятий СО, УК (обращение в прокуратуру, суд)
        if (!empty($arrData['DALNEYSHIYE-DEYSTVIYA-PRI-NEVYPOLNENII-MEROPRIYATIY-SO-UK-OBRASCHENIYE-V-PROKURATURU-SUD'])) {
            $arrPropertyValues[379] = $arrData['DALNEYSHIYE-DEYSTVIYA-PRI-NEVYPOLNENII-MEROPRIYATIY-SO-UK-OBRASCHENIYE-V-PROKURATURU-SUD'];
        }

        // Данные по загрузке в ГИС ЖКХ информации (для потребителей ком. услуги по электроснабжению)
        if (!empty($intProperty359ValueId)) {
            $arrPropertyValues[359] = $intProperty359ValueId;
            unset($intProperty359ValueId);
        }

        // Обращение потребителя
        if (!empty($arrData['OBRASCHENIYE-POTREBITELYA'])) {
            try {
                $arrPropertyValues[360] = (new Date($arrData['OBRASCHENIYE-POTREBITELYA']));
            } catch (ObjectException $e) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату обращения потребителя для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        // «Проведение измерений», начало
        if (!empty($arrData['PROVEDENIYE-IZMERENIY-NACHALO'])) {
            try {
                $arrPropertyValues[362] = (new Date($arrData['PROVEDENIYE-IZMERENIY-NACHALO']));
            } catch (ObjectException $e) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату «Проведение измерений», начало для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        // «Проведение измерений», окончание
        if (!empty($arrData['PROVEDENIYE-IZMERENIY-OKONCHANIYE'])) {
            try {
                $arrPropertyValues[363] = (new Date($arrData['PROVEDENIYE-IZMERENIY-OKONCHANIYE']));
            } catch (ObjectException $e) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату «Проведение измерений», окончание для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        // «Претензия в сетевую организацию», начало
        if (!empty($arrData['PRETENZIYA-V-SETEVUYU-ORGANIZATSIYU-NACHALO'])) {
            try {
                $arrPropertyValues[364] = (new Date($arrData['PRETENZIYA-V-SETEVUYU-ORGANIZATSIYU-NACHALO']));
            } catch (ObjectException $e) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату «Претензия в сетевую организацию», начало для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        // «Претензия в сетевую организацию», окончание
        if (!empty($arrData['PRETENZIYA-V-SETEVUYU-ORGANIZATSIYU-OKONCHANIYE'])) {
            try {
                $arrPropertyValues[365] = (new Date($arrData['PRETENZIYA-V-SETEVUYU-ORGANIZATSIYU-OKONCHANIYE']));
            } catch (ObjectException $e) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату «Претензия в сетевую организацию», окончание для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        // «Выполнение мероприятий»
        if (!empty($arrData['VYPOLNENIYE-MEROPRIYATIY'])) {
            try {
                $arrPropertyValues[367] = (new Date($arrData['VYPOLNENIYE-MEROPRIYATIY']));
            } catch (ObjectException $e) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату выполнения мероприятий для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        // «Качество соответствует ГОСТ»
        if (!empty($arrData['KACHESTVO-SOOTVETSTVUYET-GOST'])) {
            try {
                $arrPropertyValues[369] = (new Date($arrData['KACHESTVO-SOOTVETSTVUYET-GOST']));
            } catch (ObjectException $e) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось преобразовать дату «Качество соответствует ГОСТ» для загрузки. Строка № ' . $intLinesCount . '.' . PHP_EOL;
                continue;
            }
        }

        // Отделение
        if (!empty($intProperty386ValueId)) {
            $arrPropertyValues[386] = $intProperty386ValueId;
            unset($intProperty386ValueId);
        }

        // Требует внимания
        if (!empty($intProperty472ValueId)) {
            $arrPropertyValues[472] = $intProperty472ValueId;
            unset($intProperty472ValueId);
        }

        $arrElementFields = [
            'IBLOCK_ID' => 94,
            'IBLOCK_SECTION_ID' => false,
            'ACTIVE' => 'Y',
            'PROPERTY_VALUES' => $arrPropertyValues,
            'NAME' => $arrData['P-P'],
        ];

        // Кем создан
        if (!empty($intCreatedBy)) {
            $arrElementFields['CREATED_BY'] = $intCreatedBy;
            unset($intCreatedBy);
        }

        // Кем изменен
        if (!empty($intModifiedBy)) {
            $arrElementFields['MODIFIED_BY'] = $intModifiedBy;
            unset($intModifiedBy);
        }

        $objElement = new CIBlockElement();
        $intNewElementId = $objElement->Add($arrElementFields);
        if (!empty($intNewElementId)) {
            $intElementsCreated++;
            echo date('d-m-Y H:i:s') . '  |  Создан элемент [' . $intNewElementId . ']. Строка № ' . $intLinesCount . '.' . PHP_EOL;

            $booUpdateResult = $objElement->Update($intNewElementId, ['NAME' => "$intNewElementId"]);
            if (!$booUpdateResult) {
                $intErrorsCount++;
                echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось изменить элемент [' . $intNewElementId . ']. ' . $objElement->LAST_ERROR . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
            }
        } else {
            $intErrorsCount++;
            echo date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось создать элемент [' . $arrData['P-P'] . ']. ' . $objElement->LAST_ERROR . '. Строка № ' . $intLinesCount . '.' . PHP_EOL;
        }
    } else {
        echo date('d-m-Y H:i:s') . '  |  Элемент [' . $arrData['P-P'] . '] уже существует. Строка № ' . $intLinesCount . '.' . PHP_EOL;
    }
}
echo '------------------------------' . PHP_EOL .
     'Загрузка завершена в ' . date('d-m-Y H:i:s') . '.' . PHP_EOL .
     'Всего прочитано строк: ' . $intLinesCount . '.' . PHP_EOL .
     'Элементов создано: ' . $intElementsCreated . '.' . PHP_EOL .
     'Количество ошибок: ' . $intErrorsCount . '.' . PHP_EOL . PHP_EOL;

\CMain::FinalActions();