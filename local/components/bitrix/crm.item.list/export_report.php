<?php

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
require_once($_SERVER['DOCUMENT_ROOT'] . '/local/components/bitrix/crm.item.list/reports/report_manager.php');

use Bitrix\Crm\Service\Container;
use Bitrix\Crm\Service\Router;
use Bitrix\Iblock\Elements\ElementSupertableJobsTypesPrioritiesTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Type\Date;
use Local\Components\Bitrix\CrmItemList\Reports\ReportManager;

/** Идентификатор отчёта "Замена УЭС" */
const REPLACEMENT_UES_REPORT = 'replacement_ues';
global $USER;

try {
    if (!Loader::includeModule('crm')) {
        die(json_encode(['STATUS' => 'Error', 'ERROR_TEXT' => 'Не удалось подключить модуль "crm".']));
    }
} catch (\Exception $e) {
    die(json_encode(['STATUS' => 'Error', 'ERROR_TEXT' => $e->getMessage()]));
}

if (empty($_REQUEST['gridId']) || empty($_REQUEST['reportName'])) {
    die(json_encode(['STATUS' => 'Error', 'ERROR_TEXT' => 'Идентификатор грида и имя отчёта не могут быть пустыми!']));
}

try {
    $supertableReport = ReportManager::getReport($_REQUEST['reportName']);
} catch (\Exception $e) {
    die(json_encode(['STATUS' => 'Error', 'ERROR_TEXT' => 'Некорректное имя отчёта: ' . $_REQUEST['reportName']]));
}

$filter = $supertableReport::getOrmFilter($_REQUEST['gridId']);
$fileName = $supertableReport::getReportName();
$reportFieldsInfo = $supertableReport::getReportFieldsMap();
$enumUserFieldIds = $supertableReport::getEnumUserFieldIds();

$fileName = $supertableReport::getReportName() . ' ' . \date('d-m-Y-H-i-s') . '.xlsx';

// Получаем значения списков пользовательских полей
$enums = [];
switch ($_REQUEST['reportName']) {
    case 'restriction_control_with_repeated_shutdown':
    case 'restrictions_of_individuals':
    case 'skp_ivs':
    case 'skp_lists_2_3':
    case 'skp_nsu':
    case 'unauthorized_activation_check_without_shutdown':
        $enumList = CUserFieldEnum::GetList(['ID' => 'ASC'], ['USER_FIELD_ID' => $enumUserFieldIds]);
        while ($enum = $enumList->Fetch()) {
            $enums[$enum['ID']] = $enum['VALUE'];
        }
        unset($enumList);
        break;
    case 'restrictions_of_individuals_10000':
    case 'restrictions_of_legal_entities':
    case REPLACEMENT_UES_REPORT:
        $enumList = CIBlockElement::GetList(['SORT' => 'ASC'], ['IBLOCK_ID' => $enumUserFieldIds], false, false, ['ID', 'NAME']);
        while ($enum = $enumList->Fetch()) {
            $enums[$enum['ID']] = $enum['NAME'];
        }
        unset($enumList);
        break;
    default:
        die(json_encode(['STATUS' => 'Error', 'ERROR_TEXT' => 'Некорректное имя отчёта: ' . $_REQUEST['reportName']]));
}

// Получаем значения списка приоритетов работ
$priorityList = ElementSupertableJobsTypesPrioritiesTable::getList(['select' => ['ID', 'NAME']]);
while ($priority = $priorityList->fetch()) {
    $enums[$priority['ID']] = $priority['NAME'];
}
unset($priorityList, $priority);

$sptFactory = Container::getInstance()->getFactory(ReportManager::SUPERTABLE_ENTITY_ID);
if (empty($sptFactory)) die(['STATUS' => 'Error', 'ERROR_TEXT' => 'При формировании отчёта возникла ошибка. Ы:' . ReportManager::SUPERTABLE_ENTITY_ID]);

$sptFieldsInfo = $sptFactory->getFieldsInfo();
$sptUserFieldsInfo = $sptFactory->getUserFieldsInfo();
$sptAllFieldsInfo = array_merge($sptFieldsInfo, $sptUserFieldsInfo);
$items = $sptFactory->getItemsFilteredByPermissions(['filter' => $filter], $USER->GetID());

$router = new Router();
$report = [];
foreach ($items as $item) {
    $row = [];

    foreach ($reportFieldsInfo as $fieldName => $fieldParams) {
        try {
            $fieldValue = $item->get($fieldName);
        } catch (Exception) {
            continue;
        }

        $cellValue = ''; // Значение по умолчанию (пустая ячейка)
        if (is_array($fieldValue)) { // Если значение в поле документа Супертаблицы множественное
            foreach ($fieldValue as $key => $value) { // Перебираем все значения множественного поля документа
                if ($key === array_key_first($fieldValue)) { // Если это первое значение множественного поля
                    if ($value instanceof Date) { // Если значение - дата
                        $cellValue = $fieldValue->$value('d.m.Y'); // Преобразуем в строку определённого формата
                    } elseif ($sptAllFieldsInfo[$fieldName]['TYPE'] === 'file') { // Если поле хранит файл
                        $cellValue = $router->getFileUrl(ReportManager::SUPERTABLE_ENTITY_ID, $item->getId(), $fieldName, $value); // Записываем ссылку на файл
                    } elseif ($sptAllFieldsInfo[$fieldName]['TYPE'] === 'iblock_element' || $sptAllFieldsInfo[$fieldName]['TYPE'] === 'enumeration') { // Если поле хранит файл
                        $cellValue = $enums[$value];
                    } else {
                        $cellValue = $value; // По умолчанию записываем значение документа без преобразования
                    }
                } else {
                    if ($value instanceof Date) {
                        $cellValue .= ';' . $fieldValue->$value('d.m.Y');
                    } elseif ($sptAllFieldsInfo[$fieldName]['TYPE'] === 'file') {
                        $cellValue .= ';' . $router->getFileUrl(ReportManager::SUPERTABLE_ENTITY_ID, $item->getId(), $fieldName, $value);
                    } elseif ($sptAllFieldsInfo[$fieldName]['TYPE'] === 'iblock_element' || $sptAllFieldsInfo[$fieldName]['TYPE'] === 'enumeration') { // Если поле хранит файл
                        $cellValue .= $enums[$value];
                    } else {
                        $cellValue .= ';' . $value;
                    }
                }
            }
        } else {
            if ($fieldValue instanceof Date) {
                $cellValue = $fieldValue->format('d.m.Y');
            } elseif ($sptAllFieldsInfo[$fieldName]['TYPE'] === 'file') {
                $cellValue = $router->getFileUrl(ReportManager::SUPERTABLE_ENTITY_ID, $item->getId(), $fieldName, $fieldValue);
            } elseif ($sptAllFieldsInfo[$fieldName]['TYPE'] === 'iblock_element' || $sptAllFieldsInfo[$fieldName]['TYPE'] === 'enumeration') { // Если поле хранит файл
                $cellValue = $enums[$fieldValue];
            } else {
                $cellValue = $fieldValue;
            }
        }
        $row[$fieldName] = $cellValue;
    }

    $report[] = $row;
}

$headers = [];
foreach ($reportFieldsInfo as $fieldParams) {
    $headers[$fieldParams['header']] = $fieldParams['type'];
}

$excelObj = new Lib\XLSXWriter();
$excelObj->setAuthor('УЭС'); //Автор документа
$excelObj->writeSheet($report, $fileName, $headers);
$excelObj->writeToFile('/home/bitrix/www/upload/' . $fileName);

$param['STATUS'] = 'Success';
$param['URL'] = '/upload/' . $fileName;
$array = explode('/', $param['URL']);
$param['FILE_NAME'] = end($array);

\CMain::FinalActions(json_encode($param));