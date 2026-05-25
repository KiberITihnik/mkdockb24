<?php
namespace Local\Integrations\SigmaToSed;

use Local\Integrations\Tools;

class DataTransfer
{
    const LOGS_MAIN_URL = CS_PATH_BITRIX_ROOT.'/local/log/integrations/sigmatosed/datatransfer';
    const LOGS_BASE_FILE_NAME = '/sendedToSED';

    const WS_METOD_NAME = 'CreateinDoc_1';      // CreateinDoc
    const WS_DATA_KEY = 'Param';

    //const WS_HOST_URL = 'http://rds1c:81/doc_pap/ws/UES_DOC_B24'; test
    //const WS_HOST_URL = 'http://chsr-1capp.corp.uralsbyt.ru/doc_work_webservice/ws/UES_DOC_B24';
    const WS_HOST_URL = 'http://10.88.64.12:81/doc_work/ws/UES_DOC_B24';
    const WS_WSDL_URL = self::WS_HOST_URL.'?wsdl';
    const WS_LOCATION = self::WS_HOST_URL.'/'.self::WS_METOD_NAME;

    const WS_LOGIN = 'b24int160125';
    //const WS_PASSW = '4X6V)7&3g9H%yL;R}/bTqFwgznSclKZ*S/,–{_Wz&7@6I';
	const WS_PASSW = 'QPYDvfgWywnRV5ZgWNnr7pGuH';

    const SED_ANSWER_KEY_STATUS = 'Status';
    const SED_ANSWER_STATUS_OK = 'Ok';

    const AR_TECHNICAL_COMPANY_ID = ['2054455', '2054460'];
    const AR_TECHNICAL_COMPANY_INFO = [
        'BranchName' => 'Исполнительный аппарат',   // 'TECHNO BranchName',
        'INN_client' => '020000000000',             // 'TECHNO INN_client'
        'KPP_client' => '020000000',                // 'TECHNO KPP_client',
    ];
    const TECHNICAL_APPEAL_TEXT = 'Не заполнено';

    private $dealID;
    private $taskID;
    private $isCorrectIncData;

    private static $logger;
    private static $svTimeline;

    public function __construct($dealID = null, $taskID = null)
    {
        $this->dealID = intval($dealID);
        $this->taskID = intval($taskID);

        $this->isCorrectIncData = (isset($this->dealID) && $this->dealID > 0)
                            && (isset($this->taskID) && $this->taskID > 0);

        $logFile = self::LOGS_MAIN_URL.self::LOGS_BASE_FILE_NAME;
        self::$logger = new Tools\Loggers\LogToFile($logFile);
        self::$svTimeline = new Tools\Timeline\TimelineService();

        $arLogs[] = ['dealID' => $dealID, 'taskID' => $taskID];
        $arLogs[] = ['$dealID' => $this->dealID, '$taskID' => $this->taskID];
        self::$logger->logData('Recognized incoming parameters of dealID or taskID...', $arLogs);
    }

    public function SendDataToSED()
    {
        ini_set('soap.wsdl_cache_enabled', 0 );
        ini_set('soap.wsdl_cache_ttl', 0); 

        define("NO_KEEP_STATISTIC", true);
        define("NOT_CHECK_PERMISSIONS", true);
        
        $_SERVER["DOCUMENT_ROOT"] = CS_PATH_BITRIX_ROOT;
        require_once($_SERVER['DOCUMENT_ROOT']."/bitrix/modules/main/include/prolog_before.php");

        if (!$this->isCorrectIncData) {
            $arLogs = ['dealID' => $this->dealID, 'taskID' => $this->taskID];
            self::$logger->logData('Invalid incoming parameters of dealID or taskID...', $arLogs, true);
            return false;
        }

        if ( !\Bitrix\Main\Loader::includeModule("crm") ||
             !\Bitrix\Main\Loader::includeModule("iblock") ||
             !\Bitrix\Main\Loader::includeModule("tasks") ) 
        {
            self::$logger->logData('Can not include some CRM modules...', true);
            return false;
        }

        $arFinalResult = [];

            // Собираем данные напрямую из полей обращения
        $arFilter = [
            '=ID' => $this->dealID,
            'CHECK_PERMISSIONS' => 'N'
        ];
        $arDealFields = \CCrmDeal::GetListEx( [], $arFilter, false, false, ['*', 'UF_*'], false )->Fetch();

        $source = $arDealFields['SOURCE_ID'];                // Источник создания обращения (Канал связи)
        if ($source != CS_LI_DEAL_SOURCE_ID_LKUL) {
            self::$logger->logData('The Deal source is not LK UL!', $arDealFields, true);
            return false;
        }

        $arFinalResult['IDCase'] = $arDealFields['UF_CRM_18496275_IDLK'];       // пока пусто со стороны ЛК ЮЛ
        $arFinalResult['AppealDate'] = $arDealFields['BEGINDATE'];
        $arFinalResult['AppealNumber'] = $arDealFields['ID'];
        $arFinalResult['AppealText'] = $arDealFields['UF_CRM_1615535331993'];   // Описание задачи для Бэкофиса
        $arFinalResult['ContactFIO'] = trim($arDealFields['CONTACT_LAST_NAME']).' '.
                                    trim($arDealFields['CONTACT_NAME']).' '.
                                    trim($arDealFields['CONTACT_SECOND_NAME']);
        $arFinalResult['ContactPost'] = $arDealFields['CONTACT_POST'];
        $arFinalResult['TaskID'] = $this->taskID;

            // Собираем данные из инфоблоков = полям обращения
        $themeID = $arDealFields[CS_UF_DEAL_THEME_DEAL];
        $themeName = '';

        $iBlockList = \CIBlockElement::GetList( [], ['=IBLOCK_ID' => CS_IBLOCK_DEAL_THEMES_ID], false, false, ['ID', 'NAME'] );
        while ($themeItem = $iBlockList->GetNext()) {
            if ($themeItem['ID'] == $themeID) {
                $themeName = $themeItem['NAME'];
                break;
            }
        }

        $arFinalResult['SubTopic'] = $themeName;
        $arFinalResult['DocName'] = $themeName.' / '.$arDealFields['UF_CRM_1664173223'];    // Номер договора из ЛК ЮЛ

        $companyID = $arDealFields['COMPANY_ID'];
        $isCompanyTechnical = in_array($companyID, self::AR_TECHNICAL_COMPANY_ID);
        if ($isCompanyTechnical) {
                // Проверка на Технический договор, подмена данных
            foreach(self::AR_TECHNICAL_COMPANY_INFO as $key => $value) {
                $arFinalResult[$key] = $value;
            }
            unset($value);
        } 
            else 
        {
                // Собираем данные из полей объекта, которому принадлежит обращение
            $arFilter = [
                '=ID' => $companyID,
                'CHECK_PERMISSIONS' => 'N'
            ];
            $arSelect = [
                'UF_CRM_1614707439379',
                'UF_CRM_1614707321464',
                'UF_CRM_1668076128',
            ];
            $arCompanyFields = \CCrmCompany::GetListEx( [], $arFilter, false, false, $arSelect, false )->Fetch();

            $arFinalResult['BranchName'] = $arCompanyFields['UF_CRM_1614707439379'];    // Расчетное отделение
            $arFinalResult['INN_client'] = $arCompanyFields['UF_CRM_1614707321464'];    // ИНН
            $arFinalResult['KPP_client'] = $arCompanyFields['UF_CRM_1668076128'];       // КПП
        }  

            // Собираем данные о файлах, прикрепленных к задаче
        $obTaskItem = \CTaskItem::getInstance($this->taskID, CS_USER_ADMIN_ID);
        $arTaskAttachesID = $obTaskItem['UF_TASK_WEBDAV_FILES'];                   //  Массив аттачей в задаче
    
        $arSendFiles = [];
        $diskDriver = \Bitrix\Disk\Driver::getInstance();
        $isAllFileSourcesGood = true;
        foreach ($arTaskAttachesID as $attachmentID) {            
            $objAttachment = $diskDriver->getUserFieldManager()->getAttachedObjectById(intval($attachmentID));
            $fileID = $objAttachment->getObject()->getFileId();                 //  Получаем fileID по аттачу
            $fileName = $objAttachment->getObject()->getName();                 //  Получаем Оригинальное имя файла

            // 3 попытки, иногда не формируется 'SRC' файла (не успевает? для: .jpeg, )
            $isFileSource = false;
            $tryCount = 0;
            while ($tryCount < 3 && !$isFileSource) {
                $arFileInfo = \CFile::GetByID($fileID)->Fetch();
                $isFileSource = (isset($arFileInfo['SRC']) && $arFileInfo['SRC'] != '');
                if (!$isFileSource) sleep(1);
                $tryCount++;
            }
            if (!$isFileSource) $isAllFileSourcesGood = false;

            $arTemp = [
                'FileID' => $fileID,
                'FileName' => $fileName,
                'FileLink' => $arFileInfo['SRC'],
            ];
            $arSendFiles[] = $arTemp;
        }
        unset($attachmentID);

        unset($obTaskItem, $diskDriver, $objAttachment);
        $arFinalResult['FILE_INFO'] = $arSendFiles;

            // Собираем данные о телефонах и емейлах контакта
        $arContactPhones = [];
        $arContactEmeils = [];

        $contactID = $arDealFields['CONTACT_ID'];
        $dbRes = \CCrmFieldMulti::GetList([], ['ENTITY_ID' => 'CONTACT', 'ELEMENT_ID' => $contactID]);

        $countContactDataEntity = 0;
        while ($contact = $dbRes->Fetch()) {
            if ($contact['TYPE_ID'] == 'PHONE') $arContactPhones[] = $contact['VALUE'];
            if ($contact['TYPE_ID'] == 'EMAIL') $arContactEmeils[] = $contact['VALUE'];
            
            $countContactDataEntity++;
            if ($countContactDataEntity > 9) break;     //  Защита от попадания на Технический ЛС
        }
        unset($contact, $dbRes);
        $arFinalResult['ContactTel'] = $arContactPhones;
        $arFinalResult['ContactMail'] = $arContactEmeils;
            
        self::$logger->logData('All data transfer array is OK!', $arFinalResult);

        $dtoJSON = json_encode($arFinalResult);

        $arDataResult = [];
        $isFetchOk = true;
        try 
        {
            $soapClient = new \SoapClient(self::WS_WSDL_URL,
                [
                    'location' => self::WS_LOCATION,
                    'login' => self::WS_LOGIN, 
                    'password' => self::WS_PASSW,
                    'soap_version' => SOAP_1_2, 
                    'cache_wsdl' => WSDL_CACHE_NONE,
                    'trace' => true,
                    'features' => SOAP_USE_XSI_ARRAY_TYPE
                ]
            );
            $result = $soapClient->{self::WS_METOD_NAME}([self::WS_DATA_KEY => $dtoJSON]); 
            $jsonResult = $result->return;

            $arDataResult = json_decode($jsonResult, true);
            unset($result, $soapClient);
        } 
        catch (\Exception $err) 
        {
            $isFetchOk = false;
            self::$logger->logData('Soap client is out of sevice', ['Error description' => $err->getMessage()], true);

            $text = '[B]Ошибка[/B] передачи данных в СЭД, веб сервер 1С - недоступен';
            self::$svTimeline->commentToDeal($this->dealID, $text, CS_USER_ADMIN_ID);

            self::SaveFetchStatus($this->dealID, CS_LI_STATUS_SED_ERROR);
        }

        if (!$isFetchOk) return false;
        if (!$isAllFileSourcesGood) {
            self::$logger->logData('Some sources of task files is not created', $arDataResult, true);
            $text = '[B]Ошибка[/B] формирования ссылок файлов переданных из ЛК ЮЛ в задачу';
            self::$svTimeline->commentToDeal($this->dealID, $text, CS_USER_ADMIN_ID);
            self::SaveFetchStatus($this->dealID, CS_LI_STATUS_SED_ERROR);
            return false;
        }
        
        self::$logger->logData('Result of data transfer - array:', $arDataResult, true);

        $isAnswerStatusOk = ($arDataResult[self::SED_ANSWER_KEY_STATUS] === self::SED_ANSWER_STATUS_OK);
        if ($isAnswerStatusOk) {
            $text = 'Данные [B]успешно[/B] переданы на регистрацию в СЭД';
            self::$svTimeline->commentToDeal($this->dealID, $text, CS_USER_ADMIN_ID);

            self::SaveFetchStatus($this->dealID, CS_LI_STATUS_SED_SEND);
        } else {
            $text = '[B]Ошибка[/B] передачи данных в СЭД, неполные данные';
            self::$svTimeline->commentToDeal($this->dealID, $text, CS_USER_ADMIN_ID);

            self::SaveFetchStatus($this->dealID, CS_LI_STATUS_SED_ERROR);
        }
    }

    private static function SaveFetchStatus($dealID, $status)
    {
        $obDeal = new \CCrmDeal(false);
        $arFields = [CS_UF_DEAL_STATUS_SED => $status];
        $res = $obDeal->Update($dealID, $arFields, false, false, []);
    }

}
