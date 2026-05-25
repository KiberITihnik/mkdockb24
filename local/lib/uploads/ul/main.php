<?php

use Bitrix\Main\Loader;

//  This class is ready to change: Local\Integrations\Tools -> Local\Tools
use Local\Integrations\Tools;

ini_set('max_execution_time', '0');
ini_set('memory_limit', '-1');

define("NOT_CHECK_PERMISSIONS", true);
define('STOP_STATISTICS', true);
define("NO_KEEP_STATISTIC", true);
define('NO_AGENT_STATISTIC', true);

define('NO_AGENT_CHECK', true);
define('PUBLIC_AJAX_MODE', true);
define('DisableEventsCheck', true);

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
if (!Loader::includeModule('crm')) die('Can not include CRM module'.PHP_EOL);


$INTEGRATION_USER_ID = 0;                               //  Технический пользователь импорта ЮЛ
$UF_CRM_COMPANY_SERVICE_CODE = 'UF_CRM_1614705167584';
$SERVICE_CODES = Tools\Fields\EnumFieldService::getMapIdAndNameKeys($UF_CRM_COMPANY_SERVICE_CODE);

$config = base64_decode($argv[1], true);
if ($config === false) die('Can not decode incoming config string by base64_decode');

$configSet = json_decode($config, true);

echo 'Incoming config Set: '.PHP_EOL;
print_r($configSet);
echo PHP_EOL;


$provider = $configSet['PROVIDER'];
if (!isset($provider) || $provider === '') die('Can not decode config key: PROVIDER');
$sourceFile = $configSet['PART_FILE'];
if (!isset($sourceFile) || $sourceFile === '') die('Can not decode config key: PART_FILE');
$DIR_LOG_LOG = $configSet['DIR_LOG_LOG'];
if (!isset($DIR_LOG_LOG) || $DIR_LOG_LOG === '') die('Can not decode config key: DIR_LOG_LOG');

$TMP_CONTACTS_TABLE = $configSet['TMP_CONTACTS_TABLE'];
if (!isset($TMP_CONTACTS_TABLE) || $TMP_CONTACTS_TABLE === '') die('Can not decode config key: TMP_CONTACTS_TABLE');
$TMP_RELATIONS_TABLE = $configSet['TMP_RELATIONS_TABLE'];
if (!isset($TMP_RELATIONS_TABLE) || $TMP_RELATIONS_TABLE === '') die('Can not decode config key: TMP_RELATIONS_TABLE');
$COMPANY_IMPORT_TABLE = $configSet['COMPANY_IMPORT_TABLE'];
if (!isset($COMPANY_IMPORT_TABLE) || $COMPANY_IMPORT_TABLE === '') die('Can not decode config key: COMPANY_IMPORT_TABLE');
$CONTACT_ID_MAP_TABLE = $configSet['CONTACT_ID_MAP_TABLE'];
if (!isset($CONTACT_ID_MAP_TABLE) || $CONTACT_ID_MAP_TABLE === '') die('Can not decode config key: CONTACT_ID_MAP_TABLE');

$CSV_FILE_HEADERS = (array) $configSet['CSV_FILE_HEADERS'];
if (!isset($CSV_FILE_HEADERS) || count($CSV_FILE_HEADERS) === 0) die('Can not decode config key: CSV_FILE_HEADERS');

$errorLogFile       = $DIR_LOG_LOG.'/errors';
$errorEmailsLogFile = $DIR_LOG_LOG.'/badEmails';


while (ob_get_level()) {
    ob_end_flush();
}
ob_start();

echo 'Start time: '.date('d-m-Y H:i:s').PHP_EOL.PHP_EOL;

global $DB;
$companyProvider = new \CCrmCompany(false);
$contactProvider = new \CCrmContact(false);

$csvFileService = new Tools\CsvFiles\CsvFileService();
$logError = new Tools\Loggers\LogToFile($errorLogFile);
$logEmail = new Tools\Loggers\LogToFile($errorEmailsLogFile);

$count = 0;
foreach ($csvFileService->readCsvFileYield($sourceFile, $buffer = 4000) as $row)
{
    if ($row === false) continue;
    $count++;
//    if ($count > 50) break;

    $clearRow = $csvFileService::clearBadCharsInArray($row);
    if (count($CSV_FILE_HEADERS) !== count($clearRow))
    {
        $logError->logData("Invalidate CSV string, count headers !== count source data!".PHP_EOL
                                ."  File:$sourceFile, Line № $count".PHP_EOL);
        continue;
    }
    $arData = array_combine($CSV_FILE_HEADERS, $clearRow);

    $serviceCode = 0;
    foreach ($SERVICE_CODES as $key => $value)
    {
        if ($arData['KOD_USL'] === $value) $serviceCode = $key;
    }
    unset($value);
    if ($serviceCode === 0)
    {
        $logError->logData("Unknown KOD_USL={$arData['KOD_USL']} of CSV string!".PHP_EOL
                                ."  File:$sourceFile, Line № $count".PHP_EOL);
        continue;
    }

    $specDogovor = Tools\Users\UserService::FindUserByMaskFIO($arData['ESTIMATR_NAME'], 'IOF');
    $specRaschet = Tools\Users\UserService::FindUserByMaskFIO($arData['CONTRACT_NAME'], 'IOF');
    $specRealize = Tools\Users\UserService::FindUserByMaskFIO($arData['EXECUTOR_NAME'], 'IOF');
    echo "Specialists: Dogovor($specDogovor), Raschet($specRaschet), Realize($specRealize)".PHP_EOL;

    $currentTime = Date('Y.m.d H:i:s');
    $arFields = [
        'TITLE'    => $arData['ACCOUNT_NUMBER'],
        'COMMENTS' => $arData['USERS_COMMENT'],
        'ADDRESS'  => $arData['LOC_ADDR'],
        'DATE_CREATE' => $currentTime,
        'DATE_MODIFY' => $currentTime,
    ];

    $arData['DATE_UPDATE'] = Date('d.m.Y');
    $arCompanyFields = [
        'UF_CRM_1614841520'    => $specDogovor,
        'UF_CRM_1616397409'    => $specRaschet,
        'UF_CRM_1616397409S03' => $specRealize,
        'UF_CRM_1614705167584' => $serviceCode,

        'UF_CRM_1614707290191' => $arData['ACCOUNT_NUMBER'],
        'UF_CRM_1614707300942' => $arData['SHORT_NM'],
        'UF_CRM_1614707321464' => $arData['INN'],
        'UF_CRM_1614707371183' => $arData['SETUP_DT'],
        'UF_CRM_1614707380428' => $arData['CLS_DOG'],
        'UF_CRM_1614707391467' => $arData['PER_NAME'],
        'UF_CRM_1614707398003' => $arData['GRUZ_NAME'],
        'UF_CRM_1614795466624' => $arData['ADDRESS_DESCR'],
        'UF_CRM_1614795489003' => $arData['POSTAL_ADDRESS'],
        'UF_CRM_1614795500188' => $arData['GRUZ_ADDERSS'],
        'UF_CRM_1614707439379' => $arData['ACCT_DEP_NAME'],
        'UF_CRM_1613911957469' => $arData['UCHASTOK'],
        'UF_CRM_1614705785520' => $arData['AGENCY_ENERGOUCHET'],
        'UF_CRM_1614705796060' => $arData['SECTOR_ENERGOUCHET'],
        'UF_CRM_1614705683998' => $arData['LKK'],
        'UF_CRM_1614707617900' => $arData['EDO'],
        'UF_CRM_1614705953705' => $arData['CURRENT_DEBT'],
        'UF_CRM_1614707726777' => $arData['SALDO_LAST'],
        'UF_CRM_1614707746708' => $arData['LAST_CLOSED_PERIOD'],
        'UF_CRM_1614707758247' => $arData['SUM_DEBT'],
        'UF_CRM_1614707773108' => $arData['PAYMAENT'],
        'UF_CRM_1614707788664' => $arData['SUM_NOT_DEBT'],
        'UF_CRM_1614707802009' => $arData['PENI'],
        'UF_CRM_1613911893448' => $arData['LAST_PAYMENT_DATE'],
        'UF_CRM_1614706087461' => $arData['DATE_UPDATE'],
        'UF_CRM_1614584657198' => '125',                    // 125 = UL, 124 = FL
        'UF_CRM_1616944948827' => $arData['ACCT_ID'],
        'UF_CRM_1668076128'    => $arData['KPP'],
        'UF_CRM_1614705868500' => $arData['NETCOMPANY_NAME'],
    ];

    $ulCompanyID = $arData['ACCT_ID'];
    if ($arData['DL_PHONE'] === 'UNDEF') $arData['DL_PHONE'] = '';
    if ($arData['DL_EMAIL'] === 'UNDEF') $arData['DL_EMAIL'] = '';

    $isCorrectCompanyEmail = ($arData['DL_EMAIL'] == '' || check_email(trim($arData['DL_EMAIL'])));
    if (!$isCorrectCompanyEmail)
    {
        $message  = PHP_EOL."Некорректный e-mail компании, импортируемой из '$provider' в Битрикс!".PHP_EOL;
        $message .= 'Номер договора:       '.$arData['ACCOUNT_NUMBER'].PHP_EOL;
        $message .= "ID компании в '$provider':  ".$arData['ACCT_ID'].PHP_EOL;
        $message .= "Поле e-mail компании: |{$arData['DL_EMAIL']}|";
        $logEmail->logData($message, [], true);
        unset($message);
    }

    //  Ищем компанию в таблице уже импортированных юрлиц
    // Table: ul_xxxx_company_import,  Keys = [id, companyID, dogovorNumber]
    $query = "SELECT companyID FROM $COMPANY_IMPORT_TABLE WHERE dogovorNumber='{$arData['ACCOUNT_NUMBER']}'";
    $companyID = $DB->Query($query)->Fetch()['companyID'];

    if ($companyID) {
        //  Нашли компанию в таблице уже импортированных юрлиц - update данных
        unset($arFields['DATE_CREATE']);

        //  При обновлении данных прямой записью в таблицы БД, формат поля типа datetime обратный: 'YYYY.MM.DD'
        $arCompanyFields['UF_CRM_1613911893448'] = ConvertDateTime($arData['LAST_PAYMENT_DATE'], 'YYYY.MM.DD', 'ru');

        //  Обновляем контактные данные самой компании: phone, email 
        $res1 = true;
        $res2 = true;
        if ($arData['DL_PHONE'] !== '')
        {
            //  Пытаемся апдейтить данные о телефоне
            $res1 = $DB->Update('b_crm_field_multi', ['VALUE' =>  "'".$arData['DL_PHONE']."'"],
                "WHERE ENTITY_ID='COMPANY' AND ELEMENT_ID='{$companyID}' AND TYPE_ID='PHONE' AND VALUE_TYPE='WORK'");

            //  Если не получается, значит записи нет - создаем новую
            if (!$res1)
            {
                $res1 = $DB->Add('b_crm_field_multi', ['ENTITY_ID' => 'COMPANY', 'TYPE_ID' => 'PHONE', 'VALUE_TYPE' => 'WORK',
                    'COMPLEX_ID' => 'PHONE_WORK', 'ELEMENT_ID' => $companyID, 'VALUE' => $arData['DL_PHONE']]);
            }
        }
        if ($arData['DL_EMAIL'] !== '')
        {
            //  Пытаемся апдейтить данные о емейле
            $res2 = $DB->Update('b_crm_field_multi', ['VALUE' =>  "'".$arData['DL_EMAIL']."'"],
                "WHERE ENTITY_ID='COMPANY' AND ELEMENT_ID='{$companyID}' AND TYPE_ID='EMAIL' AND VALUE_TYPE='WORK'");

            //  Если не получается, значит записи нет - создаем новую
            if (!$res2)
            {
                $res2 = $DB->Add('b_crm_field_multi', ['ENTITY_ID' => 'COMPANY', 'TYPE_ID' => 'EMAIL', 'VALUE_TYPE' => 'WORK',
                    'COMPLEX_ID' => 'EMAIL_WORK', 'ELEMENT_ID' => $companyID, 'VALUE' => $arData['DL_EMAIL']]);
            }
        }

        if (!$res1 || !$res2)
        {
            $logError->logData("Error by update b_crm_field_multi, CompanyID = $companyID!".PHP_EOL);
            continue;
        }

        foreach ($arFields as $key => $value)
        {
            $arFields[$key] = "'".$value."'";
        }
        unset($value);

        foreach ($arCompanyFields as $key => $value)
        {
            $arCompanyFields[$key] = "'".$value."'";
        }
        unset($value);

        //  Обновляем все основные поля компании
        $DB->StartTransaction();
        $res1 = $DB->Update('b_crm_company', $arFields, "WHERE ID='" . $companyID . "'");
        $res2 = $DB->Update('b_uts_crm_company', $arCompanyFields, "WHERE VALUE_ID='" . $companyID . "'");
        $DB->Commit();
        if (!$res1 || !$res2)
        {
            $logError->logData("Error by update main bitrix company tables, CompanyID = $companyID!".PHP_EOL);
            continue;
        }

        echo "Success update bitrix company tables, CompanyID = $companyID".PHP_EOL;
    } else {
        //  Не нашли компанию в таблице уже импортированных юрлиц - create company
        echo "Try to Create a new bitrix company, Company TITLE = {$arData['SHORT_NM']}".PHP_EOL;

        //  При добавлении компании через CRM->add(), формат поля типа datetime обычный: 'DD.MM.YYYY'
        $arCompanyFields['UF_CRM_1613911893448'] = ConvertDateTime($arData['LAST_PAYMENT_DATE'], 'DD.MM.YYYY', 'ru');

        $arCompanyFields = array_merge($arCompanyFields, $arFields);

        //  Позволяем первоначальную регистрирацию компании с некорректным email
        if (!$isCorrectCompanyEmail)
        {
            $arData['DL_EMAIL'] = '';
        }

            //  Дополняем мультиполя компании
        $arCompanyFields['FM'] = [
            'EMAIL' => ['n0' => ['VALUE' => $arData['DL_EMAIL'], 'VALUE_TYPE' => 'WORK']],
            'PHONE' => ['n0' => ['VALUE' => $arData['DL_PHONE'], 'VALUE_TYPE' => 'WORK']],
        ];

        // Ставим отметку, что объект доступен для всех пользователей CRM
        $arCompanyFields['OPENED'] = 'Y';

        // Создаем новую компанию в Битриксе
        $arOptions = ['CURRENT_USER' => $INTEGRATION_USER_ID];
        $companyID = $companyProvider->Add($arCompanyFields, true, $arOptions);
        if (!$companyID)
        {
            $logError->logData("Error by create a new bitrix company, Company TITLE = {$arData['SHORT_NM']}!".PHP_EOL);
            $logError->logData('$arCompanyFields: ', $arCompanyFields);

            echo "Error by create a new bitrix company, Company TITLE = {$arData['SHORT_NM']}".PHP_EOL;
            continue;
        }

        //  Регистрируем новую компанию в таблице импортированных юрлиц
        // Table: ul_xxxx_company_import,  Keys = [id, companyID, dogovorNumber]
        $record = ['companyID' => $companyID, 'dogovorNumber' => $arData['ACCOUNT_NUMBER']];
        $res = $DB->Add($COMPANY_IMPORT_TABLE, $record);
        if (!$res)
        {
            $logError->logData("Error, can not register new company (ID = $companyID) at $COMPANY_IMPORT_TABLE!".PHP_EOL);
            continue;
        }

        echo "Success create company (ID = $companyID) and update bitrix company tables".PHP_EOL;
    }

    //  Обновление данных о контактах из БЮЛ
    //  Выбираем все БЮЛ контакты компании из пришедшего обновления
    $ulCompanyContacts = [];
    // Table: tmp_ul_xxxx_relations,  Keys = [id, contact_id, acct_id]
    $query = "SELECT contact_id from $TMP_RELATIONS_TABLE where acct_id='$ulCompanyID'";
    $dbRes = $DB->Query($query);
    while ($item = $dbRes->Fetch()) $ulCompanyContacts[] = $item['contact_id'];

    foreach($ulCompanyContacts as $ulContactID)
    {
        //  Вычитываем информацию о контакте из пришедшего обновления
        // Table: tmp_ul_xxxx_contacts,  Keys = [id, contact_id, description, comment, phone, email]
        $query = "SELECT * from $TMP_CONTACTS_TABLE where contact_id='$ulContactID'";
        $arContactInfo = $DB->Query($query)->Fetch();
        if (!$arContactInfo)
        {
            $logError->logData("Error, can not read data of contact_id = $ulContactID at $TMP_CONTACTS_TABLE!".PHP_EOL);
            continue;
        }

        if ($arContactInfo['phone'] === 'UNDEF') $arContactInfo['phone'] = '';
        if ($arContactInfo['email'] === 'UNDEF') $arContactInfo['email'] = '';
        if (mb_strlen($arContactInfo['comment']) < 3) $arContactInfo['comment'] = 'Не заполнено';

        $isCorrectContactEmail = ($arContactInfo['email'] == '' || check_email(trim($arContactInfo['email'])));
        if (!$isCorrectContactEmail)
        {
            $message  = PHP_EOL."Некорректный e-mail контакта, импортируемого из '$provider' в Битрикс!".PHP_EOL;
            $message .= 'Номер договора:       '.$arData['ACCOUNT_NUMBER'].PHP_EOL;
            $message .= "ID контакта в '$provider':  ".$ulContactID.PHP_EOL;
            $message .= "Поле e-mail контакта: |{$arContactInfo['email']}|";
            $logEmail->logData($message, [], true);
            unset($message);
        }

        //  Заполняем основные данные о контакте
        $arFieldsContact = [
            'FULL_NAME' => $arContactInfo['comment'],
            'NAME' => $arContactInfo['comment'],
            'CREATED_BY_ID' => $INTEGRATION_USER_ID,
            'DATE_MODIFY' => $currentTime,
            'OPENED' => 'Y',
            'EXPORT' => 'Y',
            'POST' => $arContactInfo['description'],
        ];

        //  Проверяем, есть ли уже такой контакт в системе Битрикс
        // Table: ul_xxxx_contact_id_map,  Keys = [id, contact_id, bx24_contact_id]
        $query = "SELECT bx24_contact_id from $CONTACT_ID_MAP_TABLE where contact_id='$ulContactID'";
        $bx24ContactID = $DB->Query($query)->Fetch()['bx24_contact_id'];

        if ($bx24ContactID) {
            // Контакт уже существует в Битрикс, update данных контакта
            foreach ($arFieldsContact as $key => $value)
            {
                $arFieldsContact[$key] = "'".$value."'";
            }
            unset($value);
            $res = $DB->Update('b_crm_contact', $arFieldsContact, "WHERE ID='" . $bx24ContactID . "'");
            if (!$res)
            {
                $logError->logData("Error by update main contact (ID = $bx24ContactID) data!".PHP_EOL);
                continue;
            }

            //  Обновляем дополнительные данные контакта: phone, email
            $res1 = true;
            $res2 = true;
            if ($arContactInfo['phone'] !== '')
            {
                //  Пытаемся апдейтить данные о телефоне
                $res1 = $DB->Update('b_crm_field_multi', ['VALUE' =>  "'".$arContactInfo['phone']."'"],
                    "WHERE ENTITY_ID='CONTACT' AND ELEMENT_ID='{$bx24ContactID}' AND TYPE_ID='PHONE' AND VALUE_TYPE='WORK'");

                //  Если не получается, значит записи нет - создаем новую
                if (!$res1)
                {
                    $res1 = $DB->Add('b_crm_field_multi', ['ENTITY_ID' => 'CONTACT', 'TYPE_ID' => 'PHONE', 'VALUE_TYPE' => 'WORK',
                        'COMPLEX_ID' => 'PHONE_WORK', 'ELEMENT_ID' => $bx24ContactID, 'VALUE' => $arContactInfo['phone']]);
                }
            }
            if ($arContactInfo['email'] !== '')
            {
                //  Пытаемся апдейтить данные о емейле
                $res2 = $DB->Update('b_crm_field_multi', ['VALUE' =>  "'".$arContactInfo['email']."'"],
                    "WHERE ENTITY_ID='CONTACT' AND ELEMENT_ID='{$bx24ContactID}' AND TYPE_ID='EMAIL' AND VALUE_TYPE='WORK'");

                //  Если не получается, значит записи нет - создаем новую
                if (!$res2)
                {
                    $res2 = $DB->Add('b_crm_field_multi', ['ENTITY_ID' => 'CONTACT', 'TYPE_ID' => 'EMAIL', 'VALUE_TYPE' => 'WORK',
                        'COMPLEX_ID' => 'EMAIL_WORK', 'ELEMENT_ID' => $bx24ContactID, 'VALUE' => $arContactInfo['email']]);
                }
            }

            if (!$res1 || !$res2)
            {
                $logError->logData("Error by update b_crm_field_multi, ContactID = $bx24ContactID!".PHP_EOL);
                continue;
            }

            echo "Update bitrix contact (ID = $bx24ContactID) - ok".PHP_EOL;
        } else {
            // Это новый контакт!!! - нужно его создать, приконнектить и заайдишить... 

            //  Дополняем массив полей контакта, коннектим его к компании
            $arFieldsContact['COMPANY_ID'] = $companyID;

            //  Позволяем первоначальную регистрирацию контакта с некорректным email
            if (!$isCorrectContactEmail)
            {
                $arContactInfo['email'] = '';
            }

            //  Дополняем мультиполя контакта
            $arFieldsContact['FM'] = [
                'PHONE' => ['n0' => ['VALUE' => $arContactInfo['phone'], 'VALUE_TYPE' => 'WORK']],
                'EMAIL' => ['n0' => ['VALUE' => $arContactInfo['email'], 'VALUE_TYPE' => 'WORK']],
            ];

            // Создаем новый контакт в Битриксе
            $arOptions = ['CURRENT_USER' => $INTEGRATION_USER_ID];
            $newBx24ContactID = $contactProvider->Add($arFieldsContact, true, $arOptions);
            if (!$newBx24ContactID)
            {
                $logError->logData("Error by create a new bitrix contact (contact_id = $ulContactID)!".PHP_EOL);
                continue;
            }

            //  Регистрируем новый контакт ЮЛ в системе Битрикс
            // Table: ul_xxxx_contact_id_map,  Keys = [id, contact_id, bx24_contact_id]
            $record = ['contact_id' => $ulContactID, 'bx24_contact_id' => $newBx24ContactID];
            $res = $DB->Add($CONTACT_ID_MAP_TABLE, $record);
            if (!$res)
            {
                $logError->logData("Error, can not register new contact (Bx24_ID = $newBx24ContactID) at $CONTACT_ID_MAP_TABLE!".PHP_EOL);
                continue;
            }

            echo "Create contact (Bx24_ID = $newBx24ContactID) and update bitrix company tables - ok".PHP_EOL;
        }
    }

    unset($row);
    unset($arData);
    unset($arCompanyFields);

    if (($count % 100) === 0) {
        echo 'Memory usage: '.round(memory_get_usage() / 1024 / 1024, 0).' MB' .PHP_EOL.PHP_EOL;;
    }
}

echo PHP_EOL.'End time: '.Date('d-m-Y H:i:s').PHP_EOL;
ob_end_flush();
