<?php
namespace Local\services\smsInfo\SmsInfo;
use \Bitrix\Main;
use \Bitrix\Crm;
use \Bitrix\Main\Loader;
use SendMassengers\Massengers;
use Bitrix\Tasks\Internals\Task\Result\ResultTable;
use Bitrix\Im\Model\MessageTable;

class SmsInfoOld
{
    const textSMS = 'Вы посетили офис Уралэнергосбыт. Предлагаем оценить качество обслуживания. Перейдите по ссылке '; // текст для смс
    const textSMS_TASK = 'Пожалуйста, оцените качество ответа! Перейдите по ссылке '; // текст для смс
    const iblockSuit = '66';
    const token = 'qWqiMm1zgA3udhhoD4RTDuwpgdhAq9'; /// токен для обмена
    const urlSuit = 'https://uralsbyt.ru/api/otcenka-kachestva/ifeedback.php'; // обработчик на сайте
    const urlHostSuit = 'https://uralsbyt.ru'; // хост сайта
    const iblocktheme = 55; // инфоблок с темами
    const phone = 'UF_CRM_1616509023760';
    private static $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
    const IDBiznesProcess = '462'; // идентификатор бизнес процесса


    /**
     * @param $workflowId
     * @param $state
     * @return void
     * функция после запуска БП
     */
    public static function smsOnWorkflowComplete($workflowId, $state)
    {
       // self::baclog($workflowId, '$workflowId');
        // Подключаем модули
        \CModule::IncludeModule("bizproc");
        \CModule::IncludeModule("crm");

        // Получаем workflow
        $runtime = \CBPRuntime::GetRuntime();
        $workflow = $runtime->GetWorkflow($workflowId);
        $templateId = $workflow->GetTemplateId(); // ID шаблона БП


        if($templateId != self::IDBiznesProcess){
            return;
        }
      //  self::baclog($templateId, '$templateId -- ');
        if (!$workflow) {
            self::baclog("Workflow $workflowId not found", 'ERROR');
            return;
        }
        // Получаем document ID и разбираем его
        $documentId = $workflow->GetDocumentId();

        // Проверяем что это сделка
        if ($documentId[0] != 'crm' || $documentId[1] != 'CCrmDocumentDeal') {
            self::baclog("не корректный номер в CRM deal: " . print_r($documentId, true), 'ERROR');
            return;
        }
        // Извлекаем ID сделки
        $dealId = intval(str_replace('DEAL_', '', $documentId[2]));
        if ($dealId <= 0) {
            self::baclog("не корректный номер: " . $documentId[2], 'ERROR');
            return;
        }

        $smsParams = self::getSmsParamsForDealId($dealId);

        if($smsParams['SOURCE_ID'] != 3
            || empty($smsParams['UF_CRM_DEAL_CASCANA_ID'])
            || !in_array($smsParams['UF_CRM_1615483178917'], ['ЭЭ ЮЛ', 'ТЭ ЮЛ'])) {

            return;
        }
        self::RequesterOnAfterCrmDealAdd($smsParams);
    }

    //Метод получает парметры по id сделки
    public static function getSmsParamsForDealId($dealId, $workflowId = false)
    {
        $arFilter = array(
            "ID"=>$dealId, //ищем сделку по ID
            "CHECK_PERMISSIONS"=>"N" //не проверять права доступа текущего пользователя
        );
        // Получаем данные сделки
        $resdeal = \CCrmDeal::GetList(array(), $arFilter, []);
        while ($arDealRes = $resdeal->Fetch())
        {
            $deal = $arDealRes;
        }
        $dealCat = \CCrmDeal::GetByID($dealId, false);
        //поле оценки, если заполнено
        if(!empty($dealCat['UF_CLIENT_GRADE']) || !empty($deal['UF_CLIENT_GRADE'])){
            return;
        }

        if (!$deal) {
            self::baclog("Deal #$dealId not found", 'ERROR');
            return;
        }

        // Получаем телефон (проверяем несколько полей)
        $phone = '';
        $phoneFields = ['PHONE', 'UF_CRM_1616509023760', 'UF_PHONE'];

        foreach ($phoneFields as $field) {
            if (!empty($deal[$field])) {
                $phone = $deal[$field];
                break;
            }
        }
        // self::baclog( $dealCat, '$dealCat');
        // Формируем параметры для SMS
        $smsParams = [
            'ID' => $dealId,
            'SOURCE_ID' => $dealCat['SOURCE_ID'] ?? '',
            'UF_CRM_DEAL_CASCANA_ID' => $deal['UF_CRM_DEAL_CASCANA_ID'] ?? '',
            'UF_CRM_1615483178917' => $deal['UF_CRM_1615483178917'] ?? 'ЭЭ ЮЛ',
            'phone' => $phone,
            'UF_CRM_1616509023760' => $phone,
            'token' => self::token,
            'DEAL_TITLE' => $deal['TITLE'] ?? '',
            'WORKFLOW_ID' => $workflowId,
            'BP_STATE' => $state['STATE_TITLE'] ?? 'Завершен',
            'UF_CRM_THEME_OBRASHCHENIYA'=> $deal['UF_CRM_THEME_OBRASHCHENIYA'],
            'CATEGORY_ID'=>$dealCat['CATEGORY_ID'],
        ];

        return $smsParams;
    }

    /**
     * @param $arFields
     * @return void
     * параметры при событии
     */
    public static function RequesterOnAfterCrmDealAdd($arFields)
    {
        //UF_CRM_DEAL_CASCANA_ID
        //self::baclog($arFields, '$arFields ---RequesterOnAfterCrmDealAdd');
        if($arFields['SOURCE_ID'] != 3
            || empty($arFields['UF_CRM_DEAL_CASCANA_ID'])
            || !in_array($arFields['UF_CRM_1615483178917'], ['ЭЭ ЮЛ', 'ТЭ ЮЛ'])) {
            return;
        }
        $phone = $arFields[self::phone];

        if(empty($phone)){

            return;
          /* дополнитеьный поиск телефона на объекте и в контакте
           if($arFields['COMPANY_ID'] !=0 ){
                $phone = self::CompanyID($arFields['COMPANY_ID'], '');
            }else{
                $phone = self::CompanyID($arFields['COMPANY_ID'], $arFields['CONTACT_ID']);
            }*/
        }

        if(empty($arFields['CATEGORY_ID'])){
            $arFields['CATEGORY_ID'] = (int)$arFields['CATEGORY_ID'];
        }

        if(($arFields['CATEGORY_ID'] !== 0 && empty($arFields['CATEGORY_ID'])) || empty($phone)){
            return;
        }
        $textTheme = self::CheckedTheme($arFields['UF_CRM_THEME_OBRASHCHENIYA']);

        $param = self::prepareSmsParams($arFields, $textTheme);

        $number = self::Base62encode($arFields['ID']);

        // $paramsLink = ['number' => $arFields['ID']];
       // $queryString = http_build_query($paramsLink);
       // $number = self::base64url_encode($queryString);

        $paramSms = [
            'phone'=>$phone,
            'message'=>self::textSMS.' '.self::urlHostSuit.'/ul~'.$number.' ',
            'idDeal'=>$arFields['ID'],
            'send_method'=> 'СМС'
        ];

        self::SenderParamSuit($param);
        self::SendSms($paramSms);

    }
    public static function RequesterOnBeforeCrmDealUpdate($arFields)
    {
        if ($arFields['STAGE_ID'] != 'WON') {
            return;
        }

        $dealId = $arFields['ID'];

        $smsParams = self::getSmsParamsForDealId($dealId);

        if($smsParams['SOURCE_ID'] != 8
            || !in_array($smsParams['UF_CRM_1615483178917'], ['ЭЭ ЮЛ', 'ТЭ ЮЛ'])) {
            return;
        }

        $textTheme = self::CheckedTheme($arFields['UF_CRM_THEME_OBRASHCHENIYA']);

        $param = self::prepareSmsParams($arFields, $textTheme);

        $taskId = self::getTaskDeal($dealId);

        //self::addCommentTask($taskId, $dealId);
        if(!self::checkResultTask($taskId, $dealId)){
            self::addResultTask($taskId, $dealId);
        };

        self::SenderParamSuit($param);
    }

    /**
     * Подготовка параметров для отправки в систему
     *
     * @param array $arFields
     * @param string $textTheme
     * @return array
     */
    private static function prepareSmsParams(array $arFields, string $textTheme): array
    {
        return [
            'ID_APPEAL'     => $arFields['ID'],
            'ID_TEMA_APPEAL'=> $arFields['UF_CRM_THEME_OBRASHCHENIYA'],
            'TEMA_APPEAL'   => $textTheme,
            'SERVICE_CODE'  => $arFields['UF_CRM_1615483178917'],
            'ISTOCHNIK'     => self::source($arFields['SOURCE_ID']),
            'ISPOLNITEL'    => '',
            'token'         => self::token
        ];
    }

    public static function getTaskDeal($dealId): ?int
    {
        \Bitrix\Main\Loader::includeModule('tasks');
        \Bitrix\Main\Loader::includeModule('crm');

        $task = \Bitrix\Tasks\Internals\TaskTable::getList([
            'filter' => [
                '=UF_CRM_TASK' => 'D_' . $dealId,
            ],
            'select' => ['ID'],
            'order'  => ['ID' => 'ASC'],
            'limit'  => 1,
        ])->fetch();

        $taskId = $task['ID'] ?? null;

        return $taskId;
    }

    public static function addResultTask($taskId, $dealId)
    {
        if (!$taskId) {
            return false;
        }

        $number = self::Base62encode($dealId);
        $text = self::textSMS_TASK . self::urlHostSuit . '/ul~' . $number;

        Loader::includeModule('im');
        $chatData = \Bitrix\Im\Model\ChatTable::getList(Array(
            'select' => ['ID'],
            'filter' => [
                '=ENTITY_TYPE' => 'TASKS_TASK',
                '=ENTITY_ID' => (int)$taskId,
            ]
        ))->fetch();
        if($chatData['ID']){
            return \CIMMessenger::Add(array(
                "MESSAGE" => $text,
                "TO_CHAT_ID" => $chatData['ID'],
            ));
        }
        return false;
    }
    //событие добавление отрабатывает несколько раз странное поведение аоэтому проверяем и если есть то не добавляем
    public static function checkResultTask($taskId, $dealId)
    {
        if (!$taskId) {
            return false;
        }

        $number = self::Base62encode($dealId);
        $text = self::textSMS_TASK . self::urlHostSuit . '/ul~' . $number;

        if (!Loader::includeModule('crm')) {
            throw new \Exception('Модуль CRM не подключён');
        }
        Loader::includeModule('im');

        if (!Loader::includeModule('im')) {
            return null;
        }

        $messages = MessageTable::getList([
            'select' => ['*', 'CHAT.ENTITY_ID', 'CHAT.ENTITY_TYPE'],
            'filter' => [
                '=CHAT.ENTITY_ID' => $taskId,
                '=CHAT.ENTITY_TYPE' => 'TASKS_TASK',
                'MESSAGE' => $text
            ],
            'order'  => ['DATE_CREATE' => 'DESC'],
            'limit'  => 1,
        ])->fetchAll();

        if (empty($messages)){
            return false;
        } else{
            return true;
        }
    }
    public static function base64url_encode($data) {
        $base64 = base64_encode($data);
        // Делаем base64 URL-безопасным
        return str_replace(['+', '/', '='], ['-', '_', ''], $base64);
    }

    /**
     * @param $ID
     * @param $contactID
     * @return false|string
     * поиск телефона в контакте / в компании
     */
    public static function CompanyID($ID, $contactID=null){
        // Подключаем модуль CRM
         if (!\Bitrix\Main\Loader::includeModule('crm')) {
            self::baclog("CRM module not found", 'ERROR');
            return false;
        }
       // $company = CCrmCompany::GetListEx([],['ID'=>$ID,'CHECK_PERMISSIONS'=>'N'], false, false,['UF_*', 'ADDRESS'],false);
        if($ID!=0){
            $contactIDs = \Bitrix\Crm\Binding\ContactCompanyTable::getCompanyContactIDs($ID);
            $contactIDs = $contactIDs[0];
        }else{
            $contactIDs = $contactID;
        }

        $dbCont = CCrmFieldMulti::GetList(
            array('ID' => 'asc'), //сортировка
            array(
                'ELEMENT_ID' => $contactIDs,
                 'ENTITY_ID' => "CONTACT", //"CONTACT","LEAD","DEAL"
                 'TYPE_ID' => "PHONE" //"EMAIL",
                ) //фильтр
            );
            $phone= '';
            while($arCont = $dbCont->Fetch()){
                //$arCont["VALUE"] там значение
                if($arCont['VALUE']){
                    $phone = $arCont['VALUE'];
                }
            }
        return $phone;
    }

    /**
     * @param $arParam
     * @return void
     * отпрвка SMS
     */
    public static function SendSms($arParam){
        // @var блокируем множеств отправки $lastCallTime
        static $lastCallTime = 0;
        $minInterval = 20; // минимальный интервал в секундах

        // Проверяем время с последнего вызова
        $currentTime = time();
        if ($currentTime - $lastCallTime < $minInterval) {
            self::baclog("Слишком частые отправки: $lastCallTime, текущая: $currentTime", 'INFO');
            return false;
        }

        $lastCallTime = $currentTime;
        Massengers::SendSms($arParam);
    }

    public static function SenderParamSuit($url, $param){
        self::sendPostData($url, $param);
    }

    /**
     * @param $url
     * @param $data
     * @return array
     * функция для передачи данных между хостами
     */
    public static function sendPostData($url, $data) {
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $data,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        return [
            'success' => ($httpCode >= 200 && $httpCode < 300) && empty($error),
            'http_code' => $httpCode,
            'response' => $response,
            'error' => $error
        ];
    }

    /**
     * @param $id
     * @return string
     * список источников
     */

    /**
     * Получить все источники
     * @return array
     */
    public static function getAll()
    {
        \Bitrix\Main\Loader::includeModule('crm');
        return \CCrmStatus::GetStatus('SOURCE');
    }

    /**
     * Получить источники
     * @return NAME
     */
    public static function source($id)
    {
        $sources = self::getAll();
        $result = [];
        foreach ($sources as $source) {
            $result[$source['ID']] = $source['NAME'];
        }
        return $result[$id] ?? 'Неизвестный источник';
    }


    /**
     * @param $id
     * @return false|mixed|void
     * получение данных о теме
     */
    public static function CheckedTheme($idTheme)
    {
        \CModule::IncludeModule('iblock');
        $iblock = self::iblocktheme;
        $arSelect = array("ID", "IBLOCK_ID", "NAME", "PROPERTY_*");
        $arFilter = array("IBLOCK_ID" => IntVal($iblock), "ID" => $idTheme);
        $res = \CIBlockElement::GetList(array(), $arFilter, false, array("nPageSize" => 1), $arSelect);
        $arResIblock = [];
        while ($ob = $res->GetNextElement()) {
            $arResIblock = $ob->GetFields();
        }
        if(!empty($arResIblock)){
            return $arResIblock['NAME'];
        }
    }


    /**
     * @param $dealId
     * @param $text
     * @return bool
     * добавление комментария
     */
    public static function addCommentDeal($dealId, $text){
        try {
            // Проверяем обязательные параметры
            if (empty($dealId) || empty($text)) {
                self::baclog("Empty parameters: dealId=$dealId, text=" . substr($text, 0, 50), 'ERROR');
                return false;
            }
            // Подключаем модуль CRM
            if (!\Bitrix\Main\Loader::includeModule('crm')) {
                self::baclog("CRM module not found", 'ERROR');
                return false;
            }
            $authorID = '3073';
            $settings = array('HAS_FILES' => 'N');
            // Очищаем текст
            $text = str_replace("<br>", " ", $text);
            $cleanedText =  $text;

            // Создаем запись в таймлайне
            $entryID = \Bitrix\Crm\Timeline\CommentEntry::create([
                'TEXT' => $cleanedText,
                'SETTINGS' => $settings,
                'AUTHOR_ID' => $authorID,
                'BINDINGS' => [[
                    'ENTITY_TYPE_ID' => \CCrmOwnerType::Deal,
                    'ENTITY_ID' => $dealId
                ]]
            ]);

            if (!$entryID) {
                self::baclog("Не удалось создать запись комментария", 'ERROR');
                return false;
            }

           // self::baclog("ID: $entryID", 'SUCCESS');

            // Обновляем биндинг
            $resultUpdating = \Bitrix\Crm\Timeline\Entity\TimelineBindingTable::update(
                [
                    'OWNER_ID' => $entryID,
                    'ENTITY_ID' => $dealId,
                    'ENTITY_TYPE_ID' => \CCrmOwnerType::Deal
                ],
                [
                  //  'IS_FIXED' => 'Y'
                ]
            );

            if ($resultUpdating->isSuccess()) {

                self::baclog("Привязка обновлена", 'SUCCESS');
                return true;
            } else {

                $errors = $resultUpdating->getErrorMessages();
                self::baclog("Failed to update: " . implode(', ', $errors), 'ERROR');
                return false;
            }

        } catch (\Exception $e) {
            // В случае ошибки тоже снимаем блокировку

            self::baclog("Exception in addCommentDeal: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    // Кодирование числа в Base62
    public static function Base62encode($number) {
        if (!is_numeric($number)) return false;

        $number = (int)$number;
        if ($number == 0) return '0';

        $result = '';
        $base = 62;

        while ($number > 0) {
            $result = self::$chars[$number % $base] . $result;
            $number = intval($number / $base);
        }

        return $result;
    }

    // Декодирование Base62 в число
    public static function Base62decode($data) {
        $result = 0;
        $base = 62;
        $length = strlen($data);

        for ($i = 0; $i < $length; $i++) {
            $char = $data[$i];
            $pos = strpos(self::$chars, $char);

            if ($pos === false) {
                return false; // Неверный символ
            }

            $result = $result * $base + $pos;
        }

        return $result;
    }

    public static function baclog($arResIblock, $nameLog=null){
        $log = "\n------------------------\n";
        $log .= print_r($arResIblock, 1);
        $log .= "\n------------------------\n";
        file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/local/log/services/smsInfo/smsInfo-'.date('d.m.Y').'.log', date('d.m.Y H:i:s').' - '.$nameLog.' = '.$log,
            FILE_APPEND);
    }

}