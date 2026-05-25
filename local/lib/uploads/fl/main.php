<?php

use Bitrix\Crm\Service\Container;
use Bitrix\Main\ArgumentException;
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
if (!Loader::includeModule('crm') ||
    !Loader::includeModule('iblock')) die('Can not include some CRM module'.PHP_EOL);


$INTEGRATION_USER_ID = 0;                               //  Технический пользователь импорта ЮЛ
$UF_CRM_COMPANY_SERVICE_CODE = 'UF_CRM_1614705167584';
$ELS_ENTITY_ID = 136;
//$SERVICE_CODES = Tools\Fields\EnumFieldService::getMapIdAndNameKeys($UF_CRM_COMPANY_SERVICE_CODE);
$SERVICE_CODES = Tools\Fields\EnumFieldService::getMapIdAndXmlKeys($UF_CRM_COMPANY_SERVICE_CODE);
$config = base64_decode($argv[1], true);
if ($config === false) die('Can not decode incoming config string by base64_decode');

$configSet = json_decode($config, true);

//echo 'Incoming config Set: '.PHP_EOL;
//print_r($configSet);
//echo PHP_EOL;


$provider = $configSet['PROVIDER'];
if (!isset($provider) || $provider === '') die('Can not decode config key: PROVIDER');

$sourceFile = $configSet['PART_FILE'];
if (!isset($sourceFile) || $sourceFile === '') die('Can not decode config key: PART_FILE');

$DIR_LOG_LOG = $configSet['DIR_LOG_LOG'];
if (!isset($DIR_LOG_LOG) || $DIR_LOG_LOG === '') die('Can not decode config key: DIR_LOG_LOG');

$COMPANY_IMPORT_TABLE = $configSet['COMPANY_IMPORT_TABLE'];
if (!isset($COMPANY_IMPORT_TABLE) || $COMPANY_IMPORT_TABLE === '')
        die('Can not decode config key: COMPANY_IMPORT_TABLE');

$COMPANY_IBLOCK_IMPORT_TABLE = $configSet['COMPANY_IBLOCK_IMPORT_TABLE'];
if (!isset($COMPANY_IBLOCK_IMPORT_TABLE) || $COMPANY_IBLOCK_IMPORT_TABLE === '')
        die('Can not decode config key: COMPANY_IBLOCK_IMPORT_TABLE');

$CSV_FILE_HEADERS = (array) $configSet['CSV_FILE_HEADERS'];

if (!isset($CSV_FILE_HEADERS) || count($CSV_FILE_HEADERS) === 0) die('Can not decode config key: CSV_FILE_HEADERS');

$errorLogFile = $DIR_LOG_LOG.'/errors';

if ($provider !== 'EE_BFL' && $provider !== 'TE_BFL') {
    $elsFactory = Container::getInstance()->getFactory($ELS_ENTITY_ID);
    if (empty($elsFactory)) die('Can not get ELS factory');
    $companyFactory = Container::getInstance()->getFactory(CCrmOwnerType::Company);
    if (empty($companyFactory)) die('Can not get Company factory');
    $dealFactory = Container::getInstance()->getFactory(CCrmOwnerType::Deal);
    if (empty($dealFactory)) die('Can not get Deal factory');
}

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

$count = 0;
$countUpdate = 0;
$countElsCreate = 0;
$countCreate = 0;
foreach ($csvFileService->readCsvFileYield($sourceFile, $buffer = 8192) as $row)
{
    if ($row === false) break;
    $count++;
//    if ($count > 1) break;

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
        if (($arData['KOD_USL'] === $value) || (mb_substr($arData['KOD_USL'], 0, -2) === $value)) $serviceCode = $key;
    }
    unset($value);
    if ($serviceCode === 0)
    {
        $logError->logData("Unknown KOD_USL={$arData['KOD_USL']} of CSV string!".PHP_EOL
            ."  File:$sourceFile, Line № $count".PHP_EOL);
        continue;
	   //$serviceCode = 709;
    }

    $dateDATAPOK    = convertDateTimeToFormat($arData['DATAPOK'], $format = 'd.m.Y h:i:s');
    $dateMTR_S_DT1  = convertDateTimeToFormat($arData['MTR_S_DT'], $format = 'd.m.Y h:i:s');

    $currentTime = date('d.m.Y H:i:s');
    $arCompanyFields = [
        'UF_CRM_1614705167584' => $serviceCode,
        'UF_CRM_1613818666735' => $arData['LS'],
        'UF_CRM_1614588230010' => $arData['FIO'],
        'UF_CRM_1614705655323' => $arData['CNT_REG'],
        'UF_CRM_1614705671083' => $arData['ROOM_AREA'],
        'UF_CRM_1614705683998' => $arData['PR_LK'],
        'UF_CRM_1614707321464' => $arData['INN'],
        'UF_CRM_1613911308229' => $arData['OTDELENIE'],
        'UF_CRM_1614705785520' => $arData['PREDST_NAME'],
        'UF_CRM_1614705796060' => $arData['SECTOR_NAME'],
        'UF_CRM_1613911957469' => $arData['RAION_NAME'],
        'UF_CRM_1614705839397' => $arData['PR_MKD'],
        'UF_CRM_1614705858564' => $arData['UPR_COMP_NAME'],
        'UF_CRM_1614705868500' => $arData['NETWORK_NAME'],
        'UF_CRM_1614705876361' => $arData['GIS_LS'],
        'UF_CRM_1614705918719' => $arData['VID_TARIF'],
        'UF_CRM_1614705935796' => $arData['TARIF_D'],
        'UF_CRM_1614705944123' => $arData['TARIF_N'],
        'UF_CRM_1614705953705' => $arData['SALDO'],
        'UF_CRM_1613911848572' => $arData['OPL_SUM'],

        'UF_CRM_1613911758474' => $arData['DOLG_SUM'],
        'UF_CRM_1614705985261' => $arData['OGR_DATE'],
        'UF_CRM_1614705995281' => $arData['UVED_DATE'],
        'UF_CRM_1614706004320' => $arData['UVED_VID_VR'],
        'UF_CRM_1614706012521' => $arData['OGR_PLAN_DATE'],
        'UF_CRM_1614706020848' => $arData['INF_DZ'],
        'UF_CRM_1614706029067' => $arData['PR_GR_DZ'],
        'UF_CRM_1614706053516' => $arData['PRIMECH'],
        'UF_CRM_1614706087461' => $currentTime,               // CRM_COMPANY 'Дата последнего обновления информациия'
        'UF_CRM_1614584657198' => '124',                      // 125 = UL, 124 = FL
        'UF_CRM_1614717321995' => $arData['BADGE_NBR'],
        'UF_CRM_1616944948827' => $arData['ABONENT_ID'],
        'UF_CRM_1618837700008' => $arData['RAION_NPP'],
        //'UF_KRATKOE_NAME_SETEVOI_ORGANIZACII' => $arData['NET_SHORT'],
    ];

    if($arData['ADRESS_OO'] === '') $arData['ADRESS_OO'] = 'Не заполено';
    if($arData['ADRESS_DS'] === '') $arData['ADRESS_DS'] = 'Не заполено';

    //$companyID = $DB->Query("SELECT companyID FROM $COMPANY_IMPORT_TABLE WHERE ls='{$arData['LS']}'")->fetch()['companyID'];
    $companyID = $DB->Query("SELECT comp.ID FROM b_crm_company as comp left join b_uts_crm_company field on  comp.ID = field.VALUE_ID where field.UF_CRM_1613818666735 = '{$arData['LS']}' and field.UF_CRM_1614705167584 = '{$serviceCode}'")->fetch()['ID'];

    if ($companyID)
    {
            //  Date format by direct write to DB are 'Y.m.d' !!!
        $arCompanyFields['UF_CRM_1613911893448'] = convertDateTimeToFormat($arData['OPL_DATE'], $format = 'Y.m.d');

        foreach ($arCompanyFields as $key => $value)
        {
            $arCompanyFields[$key] = "'".$value."'";
        }
        unset($value);

        $iblockElement = $DB->Query("SELECT ID FROM b_iblock_element WHERE NAME='{$arData['NET_SHORT']}' AND IBLOCK_ID=(SELECT ID FROM b_iblock WHERE CODE='shortNameCo')")->fetch();
        $arCompanyFields['UF_KRATKOE_NAME_SETEVOI_ORGANIZACII'] = $iblockElement ? $iblockElement['ID'] : null;

        //  Обновляем все основные поля компании + адрес
        $DB->StartTransaction();
		
            $DB->Update('b_uts_crm_company', $arCompanyFields, "WHERE VALUE_ID='" . $companyID . "'");            
			//usleep(5000);
			$DB->Update('b_crm_addr',['ADDRESS_1' => "'" . $arData['ADRESS_OO'] . "'",'LOC_ADDR_ID' => '0'],"WHERE ANCHOR_ID='".$companyID."' AND TYPE_ID='1'");
           
		    $DB->Update('b_crm_addr',['ADDRESS_1' => "'" . $arData['ADRESS_DS'] . "'",'LOC_ADDR_ID' => '0'],"WHERE ANCHOR_ID='".$companyID."' AND TYPE_ID='11'");
		   
        if (strlen($strError) <= 0) {
            $DB->Commit();
        } else {
            $DB->Rollback();
            $logError->logData("Error by update main bitrix company table, CompanyID = $companyID!".PHP_EOL);
        }


        //     По физ лицам - отсутсвует механизм обновления данных о привязанных контактах.
        // Контакты создаются и заполняются ТОЛЬКО в случе первоначального создания объекта.
        // Далее вся информация об ID созданных контактов - никуда не записывается.

        //  Обновляем данные инфоблока "Приборы учета"
        $iblockEl = $DB->Query("SELECT iblockID FROM $COMPANY_IBLOCK_IMPORT_TABLE WHERE `companyID`='{$companyID}'")->Fetch()['iblockID'];
        $DB->StartTransaction();
        $DB->Update('b_iblock_element', ['NAME' => "'".$arData['BADGE_NBR']."'"], "WHERE ID='" . $iblockEl . "'");
        if (strlen($strError) <= 0) {
            $DB->Commit();
            echo 'Update company with ID = '.$companyID.'  - Success'.PHP_EOL;
        } else {
            $DB->Rollback();
            $logError->logData("Error by update iblock PU bitrix company, CompanyID = $companyID!".PHP_EOL);
            echo 'Update company with ID = '.$companyID.'  - False'.PHP_EOL;
        }

        $propertyValues = [
            'DATA_POSLEDNIKH_POKAZANIY' => $dateDATAPOK,
            'POKAZANIYA_PU_EE_POSLEDNIE_DEN' => $arData['POKDEN'],
            'POKAZANIYA_PU_EE_POSLEDNIE_NOCH' => $arData['POKNOCH'],
            'POKAZANIYA_PU_GVS_M3' => $arData['POK_GVS'],
            'POKAZANIYA_PU_TEPLO_GKALL' => $arData['POK_TEPLO'],
            'TIP_PU' => $arData['METER_TYPE'],
            'DATA_SLEDUYUSHCHEY_POVERKI_PU' => $dateMTR_S_DT1,
            'SOBSTVENNIK' => trim($arData['METER_RESPONSIBLE']),
            'MEZHPOVEROCHNYY_INTERVAL' => $arData['METERTYPE_CHECK'],
        ];
        if ($arData['COMENT']) {
            $propertyValues['KOMMENTARIY'] = $arData['COMENT'];
        }
        if ($arData['IS_ASCUE_POINT'] == 0) {
            $propertyValues['DISTANTSIONNOE_UPRAVLENIE'] = 267;
        } else {
            $propertyValues['DISTANTSIONNOE_UPRAVLENIE'] = 266;
        }
        /*
         * В коде используется CIBlockElement из-за быстродействия.
         * Аналог обновления элемента инфоблока и его свойств на D7 ниже.
         *
         * $iblock = \Bitrix\Iblock\Iblock::wakeUp(53);
         * $element = $iblock->getEntityDataClass()::getByPrimary(1134165)->fetchObject();
         * $element->set('DATA_SLEDUYUSHCHEY_POVERKI_PU', $dateMTR_S_DT1);
         * $element->set('DATA_POSLEDNIKH_POKAZANIY', $dateDATAPOK);
         * $element->set('POKAZANIYA_PU_EE_POSLEDNIE_DEN', $arData['POKDEN']);
         * $element->set('POKAZANIYA_PU_EE_POSLEDNIE_NOCH', $arData['POKNOCH']);
         * $element->set('POKAZANIYA_PU_GVS_M3', $arData['POK_GVS']);
         * $element->set('POKAZANIYA_PU_TEPLO_GKALL', $arData['POK_TEPLO']);
         * $element->set('TIP_PU', $arData['METER_TYPE']);
         * if ($arData['COMENT']) {
         * $element->set('KOMMENTARIY', $arData['COMENT']);
         * }
         * $element->set('ZNACHNOST_PU', 'b7m3EtSSrPaKzjpt');
         * if ($arData['IS_ASCUE_POINT'] == 0) {
         * $element->set('DISTANTSIONNOE_UPRAVLENIE', 267);
         * } else {
         * $element->set('DISTANTSIONNOE_UPRAVLENIE', 266);
         * }
         * $element->set('SOBSTVENNIK', trim($arData['METER_RESPONSIBLE']));
         * $element->set('MEZHPOVEROCHNYY_INTERVAL', $arData['METERTYPE_CHECK']);
         * $element->save();
         */
        CIBlockElement::SetPropertyValuesEx($iblockEl, false, $propertyValues);
        unset($propertyValues);

        $countUpdate++;
      
    }
    else
    {
            //  Date format by Bitrix create entity are 'd.m.Y' !!!
        $arCompanyFields['UF_CRM_1613911893448'] = convertDateTimeToFormat($arData['OPL_DATE'], $format = 'd.m.Y');

        $arCompanyFields['TITLE'] = $arData['LS'];
        $arCompanyFields['HAS_PHONE'] = 'N';
        $arCompanyFields['HAS_EMAIL'] = 'N';
        $arCompanyFields['ADDRESS'] = $arData['ADRESS_OO'];
        $arCompanyFields['OPENED'] = 'Y';

        $iblockElement = $DB->Query("SELECT ID FROM b_iblock_element WHERE NAME='{$arData['NET_SHORT']}' AND IBLOCK_ID=(SELECT ID FROM b_iblock WHERE CODE='shortNameCo')")->fetch();
        $arCompanyFields['UF_KRATKOE_NAME_SETEVOI_ORGANIZACII'] = $iblockElement ? $iblockElement['ID'] : null;

        // Создаем новую компанию в Битриксе
        $arOptions = ['CURRENT_USER' => $INTEGRATION_USER_ID];
        $companyID = $companyProvider->Add($arCompanyFields, true, $arOptions);
        if (!$companyID)
        {
            $logError->logData("Error by create a new bitrix company, Company TITLE = {$arData['LS']}!".PHP_EOL);
            $logError->logData('$arCompanyFields: ', $arCompanyFields);

            echo "Error by create a new bitrix company, Company TITLE = {$arData['LS']}".PHP_EOL;
            continue;
        }
        // обновляем в созданной компании адрес доставки
        //$DB->StartTransaction();
        $DB->Update('b_crm_addr',['ADDRESS_1' => "'" . $arData['ADRESS_DS'] . "'",'LOC_ADDR_ID' => '0'],"WHERE ANCHOR_ID='".$companyID."' AND TYPE_ID='11'");
        //  Регистрируем новую компанию в таблице импортированных физлиц
        // Table: fl_company_ls_import,  Keys = [id, companyID, ls]
        $record = ['companyID' => $companyID, 'ls' => $arData['LS']];
        $res = $DB->Add($COMPANY_IMPORT_TABLE, $record);
        if (!$res)
        {
            $logError->logData("Error, can not register new company (ID = $companyID) at $COMPANY_IMPORT_TABLE!".PHP_EOL);
            continue;
        }

        //  Создаем контакты новой компании
        /*$newContacts = getContactsData($arData['LS'], $arData['CONTACT_IS_MAIN'], $arData['COMENT'], $arData['PHONE'], $arData['EMAIL']);

        foreach ($newContacts as $contact)
        {
            $arFieldsContact = [];
            $arFieldsContact['FULL_NAME']       = $contact['NAME'];
            $arFieldsContact['NAME']            = $contact['NAME'];
            $arFieldsContact['COMPANY_ID']      = $companyID;
            $arFieldsContact['CREATED_BY_ID']   = 0;
            $arFieldsContact['OPENED']          = 'Y';
            $arFieldsContact['EXPORT']          = 'Y';

            $arFieldsContact['FM']['PHONE'] = ['n0' => ['VALUE' => $contact['PHONE'], 'VALUE_TYPE' => 'WORK']];

            $isEmptyEmail   = ($contact['EMAIL'] === '');
            $isCorrectEmail = check_email(trim($contact['EMAIL']));
            if (!$isEmptyEmail && $isCorrectEmail) {
                $arFieldsContact['FM']['EMAIL'] = ['n0' => ['VALUE' => $contact['EMAIL'], 'VALUE_TYPE' => 'WORK']];
            }

            $contactId = $contactProvider->Add($arFieldsContact);
            if (!$contactId) {
                $logError->logData("Error by create new contact for new company, CompanyID = $companyID!".PHP_EOL);
                continue;
            }

            if (!$isEmptyEmail && !$isCorrectEmail)     // Bitrix not create contact with incorrect email, save email later by DB
            {
                $res = $DB->Add('b_crm_field_multi', ['ENTITY_ID' => 'CONTACT', 'TYPE_ID' => 'EMAIL', 'VALUE_TYPE' => 'WORK',
                    'COMPLEX_ID' => 'EMAIL_WORK', 'ELEMENT_ID' => $contactId, 'VALUE' => $contact['EMAIL']]);

                if (!$res)
                {
                    $logError->logData("Error by update Email at b_crm_field_multi, ContactID = $contactId!".PHP_EOL);
                }
            }
        }
        unset($contact);*/

        //  Создаем новый элемент инфоблока "Приборы учета"
        $iblockEl = intval($DB->Add('b_iblock_element', [
            'TIMESTAMP_X' => $currentTime,
            'DATE_CREATE' => $currentTime,
            'CREATED_BY'  => $INTEGRATION_USER_ID,
            'MODIFIED_BY' => $INTEGRATION_USER_ID,
            'IBLOCK_ID'   => '53',
            'ACTIVE'      => 'Y',
            'NAME'        => $arData['BADGE_NBR'],
            'SORT'        => '500'
        ]));
        if (!$iblockEl)
        {
            $logError->logData("Error, can not create new iblock(53) element(PU) company (ID = $companyID) at b_iblock_element!".PHP_EOL);
            continue;
        }

        //  Регистрируем новый элемента инфоблока "Приборы учета" таблице
        // Table: fl_company_iblock_import,  Keys = [id, companyID, iblockID]
        $record = ['companyID' => $companyID,'iblockID' => $iblockEl];
        $res = $DB->Add($COMPANY_IBLOCK_IMPORT_TABLE, $record);
        if (!$res)
        {
            $logError->logData("Error, can not add new iblock element company (ID = $companyID) at $COMPANY_IBLOCK_IMPORT_TABLE!".PHP_EOL);
            continue;
        }

        //  Создаем данные элемента инфоблока "Приборы учета"
        $propertyValues = [
            'OBEKT' => $companyID,
            'DATA_POSLEDNIKH_POKAZANIY' => $dateDATAPOK,
            'POKAZANIYA_PU_EE_POSLEDNIE_DEN' => $arData['POKDEN'],
            'POKAZANIYA_PU_EE_POSLEDNIE_NOCH' => $arData['POKNOCH'],
            'POKAZANIYA_PU_GVS_M3' => $arData['POK_GVS'],
            'POKAZANIYA_PU_TEPLO_GKALL' => $arData['POK_TEPLO'],
            'TIP_PU' => $arData['METER_TYPE'],
            'DATA_SLEDUYUSHCHEY_POVERKI_PU' => $dateMTR_S_DT1,
            'SOBSTVENNIK' => trim($arData['METER_RESPONSIBLE']),
            'MEZHPOVEROCHNYY_INTERVAL' => $arData['METERTYPE_CHECK'],
        ];
        if ($arData['COMENT']) {
            $propertyValues['KOMMENTARIY'] = $arData['COMENT'];
        }
        if ($arData['IS_ASCUE_POINT'] == 0) {
            $propertyValues['DISTANTSIONNOE_UPRAVLENIE'] = 267;
        } else {
            $propertyValues['DISTANTSIONNOE_UPRAVLENIE'] = 266;
        }
        CIBlockElement::SetPropertyValuesEx($iblockEl, false, $propertyValues);
        unset($propertyValues);

        $countCreate++;
        echo 'Create company with ID = '.$companyID.'  - Success'.PHP_EOL;
    }

    if ($provider !== 'EE_BFL' && $provider !== 'TE_BFL' && !empty($companyID) && !empty($elsFactory) && !empty($companyFactory) && !empty($dealFactory)) {
        $elsId = $DB->Query("SELECT ID FROM b_crm_dynamic_items_$ELS_ENTITY_ID WHERE TITLE='{$arData['ELS']}'")->Fetch()['ID'];
        if (empty($elsId)) {
            $elsItem = $elsFactory->createItem();
            $elsItem->setTitle($arData['ELS']);
            $addOperation = $elsFactory->getAddOperation($elsItem)->disableCheckAccess()->disableCheckFields()->disableBizProc()->disableAutomation();
            $addOperationResult = $addOperation->launch();
            unset($addOperation);

            if (!$addOperationResult->isSuccess()) {
                $logError->logData('Error by create a new bitrix els, ELS TITLE = ' . $arData['ELS'] . PHP_EOL);
                continue;
            }
            unset($addOperationResult);

            $elsId = $elsItem->getId();
            unset($elsItem);

            if (empty($elsId)) {
                $logError->logData("Couldn't get the ELS ID" . PHP_EOL);
                continue;
            }
            $countElsCreate++;
            echo 'Create els with ID = '. $elsId .'  - Success'.PHP_EOL;
        }

        $companyItem  = $companyFactory->getItems(['filter' => ['=ID' => $companyID], 'select' => ['ID'], 'limit' => 1])[0];
        if (empty($companyItem)) {
            $logError->logData("Couldn't get the Company Item".PHP_EOL);
            continue;
        }

        try {
            $companyItem->set('UF_CRM_1624979509', $arData['ELS']);
            $companyItem->set('PARENT_ID_' . $ELS_ENTITY_ID, $elsId);
        } catch (ArgumentException $e) {
            $logError->logData($e->getMessage() . PHP_EOL);
            continue;
        }
        $companyUpdateOperation = $companyFactory->getUpdateOperation($companyItem)->disableCheckAccess()->disableCheckFields()->disableBizProc()->disableAutomation();
        unset($companyItem);

        $companyUpdateOperationResult = $companyUpdateOperation->launch();
        unset($companyUpdateOperation);

        if (!$companyUpdateOperationResult->isSuccess()) {
            $logError->logData('Error by update a bitrix company, Company ID = ' . $companyID . PHP_EOL);
            continue;
        }
        unset($companyUpdateOperationResult);

        $dealItems = $dealFactory->getItems(['filter' => ['=COMPANY_ID' => $companyID], 'select' => ['ID']]);
        foreach ($dealItems as $dealItem) {
            $dealData = $dealItem->getCompatibleData();

            try {
                $dealItem->set('PARENT_ID_' . $ELS_ENTITY_ID, $elsId);
            } catch (ArgumentException $e) {
                $logError->logData($e->getMessage() . PHP_EOL);
                continue;
            }
            $updateOperation = $dealFactory->getUpdateOperation($dealItem)->disableCheckAccess()->disableCheckFields()->disableBizProc()->disableAutomation();
            $updateOperationResult = $updateOperation->launch();
            unset($updateOperation);

            if (!$updateOperationResult->isSuccess()) {
                $logError->logData('Error by update a bitrix deal, Deal ID = ' . $dealData['ID'] . PHP_EOL);
                continue;
            }

            unset($dealData, $updateOperationResult);
        }
    }

    unset($row);
    unset($arData);
    unset($arCompanyFields);

    if (($count % 100) === 0) {
        echo 'Memory usage: '.round(memory_get_usage() / 1024 / 1024, 0).' MB' .PHP_EOL.PHP_EOL;;
    }
}

echo PHP_EOL;
echo 'Updated '.$countUpdate.' accounts'.PHP_EOL;
echo 'Created '.$countCreate.' accounts'.PHP_EOL;
echo 'Created '.$countElsCreate.' els'.PHP_EOL;
echo PHP_EOL.'End time: '.Date('d-m-Y H:i:s').PHP_EOL;
ob_end_flush();


function convertDateTimeToFormat(string $data, string $format) : string
{
    if ($data === '') return '';

    $dateTimeStamp = strtotime( str_replace('.', '-', $data) );
    $obDateTime    = new \DateTime();
    $obDateTime->setTimestamp($dateTimeStamp);

    return $obDateTime->format($format);
}

function getContactsData($LS, $CONTACT_IS_MAIN, $COMENT, $PHONE, $EMAIL) : array
{
    $isNotAnyContacts = (trim($COMENT) === '' & trim($PHONE) === '' & trim($EMAIL) ==='');
    if($isNotAnyContacts) return [];

    $separator = '&';
    $titles = $phones = $emails = [];

    $isSingleContact = (strpos($CONTACT_IS_MAIN, $separator) === false);

    if ($isSingleContact) {
        $titles[]   = $COMENT;
        $phones[]   = $PHONE;
        $emails[]   = $EMAIL;
        $contacts[] = $CONTACT_IS_MAIN;
    } else {
        $titles     = explode($separator, $COMENT);
        $phones     = explode($separator, $PHONE);
        $emails     = explode($separator, $EMAIL);
        $contacts   = explode($separator, $CONTACT_IS_MAIN);
    }

    $result = [];
    foreach ($contacts as $key => $value) {
        $contact = [];

        $title = (isset($titles[$key]) && $titles[$key] !== '') ? str_replace(' ', '', $titles[$key]) : '';
        if ($title === '') $title = 'Контакт № '.($key + 1);
        $title = $title.' - '.$LS;

        $phone = (isset($phones[$key]) && $phones[$key] !== '') ? str_replace(' ', '', $phones[$key]) : '';
        if ($phone === '') $phone = 'Не заполнено';

        $email = (isset($emails[$key]) && $emails[$key] !== '') ? str_replace(' ', '', $emails[$key]) : '';

        $contact['NAME']  = $title;
        $contact['PHONE'] = $phone;
        $contact['EMAIL'] = $email;

        $result[] = $contact;
    }

    return $result;
}
