<?php

namespace Local\services\smsInfo\SmsInfo;

use Bitrix\Crm\Binding\ContactCompanyTable;
use Bitrix\Crm\Timeline\CommentEntry;
use Bitrix\Crm\Timeline\Entity\TimelineBindingTable;
use Bitrix\Main\Loader;
use Bitrix\Tasks\Internals\TaskTable;
use CBPRuntime;
use CCrmDeal;
use CCrmOwnerType;
use CCrmStatus;
use CIBlockElement;
use CModule;
use Exception;
use SendMassengers\Massengers;

class SmsInfoNew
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

    const OCHNOYE_OBSLUZHIVANIYE = 3;
    const LICHNYY_KABINET_UL = 8;

    /**
     * Обработчик завершения бизнес-процесса.
     * Проверяет, что бизнес-процесс относится к нужному шаблону,
     * извлекает ID сделки и, если оценка клиента не заполнена,
     * инициирует отправку SMS через RequesterOnAfterCrmDealAdd().
     *
     * @param string $workflowId Идентификатор бизнес-процесса
     * @param array $state Состояние бизнес-процесса
     * @return void
     */
    public static function smsOnWorkflowComplete($workflowId, $state)
    {

        // self::baclog($workflowId, '$workflowId');
        // Подключаем модули
        CModule::IncludeModule("bizproc");
        CModule::IncludeModule("crm");

        // Получаем workflow
        $runtime = CBPRuntime::GetRuntime();
        $workflow = $runtime->GetWorkflow($workflowId);
        $templateId = $workflow->GetTemplateId(); // ID шаблона БП
        file_put_contents('/home/bitrix/www/local/log/services/smsinfo/test.log', '3' . print_r("", true) . PHP_EOL, FILE_APPEND);
        file_put_contents('/home/bitrix/www/local/log/services/smsinfo/test.log', '$templateId =' . print_r($templateId, true) . PHP_EOL, FILE_APPEND);

        if ($templateId != self::IDBiznesProcess) {
            return;
        }

        //  self::baclog($templateId, '$templateId -- ');
        if (!$workflow) {
            self::baclog("Workflow $workflowId not found", 'ERROR');
            return;
        }
        // Получаем document ID и разбираем его
        $documentId = $workflow->GetDocumentId();
        file_put_contents('/home/bitrix/www/local/log/services/smsinfo/test.log', '4' . print_r("", true) . PHP_EOL, FILE_APPEND);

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

        $arFilter = array(
            "ID" => $dealId, //ищем сделку по ID
            "CHECK_PERMISSIONS" => "N" //не проверять права доступа текущего пользователя
        );
        // Получаем данные сделки
        $resdeal = CCrmDeal::GetList(array(), $arFilter, []);
        while ($arDealRes = $resdeal->Fetch()) {
            $deal = $arDealRes;
        }
        $dealCat = CCrmDeal::GetByID($dealId, false);
        //поле оценки , если заполнено
        if (!empty($dealCat['UF_CLIENT_GRADE']) || !empty($deal['UF_CLIENT_GRADE'])) {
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
        file_put_contents('/home/bitrix/www/local/log/services/smsinfo/test.log', '5' . print_r("", true) . PHP_EOL, FILE_APPEND);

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
            'UF_CRM_THEME_OBRASHCHENIYA' => $deal['UF_CRM_THEME_OBRASHCHENIYA'],
            'CATEGORY_ID' => $dealCat['CATEGORY_ID'],
        ];

        self::RequesterOnAfterCrmDealAdd($smsParams);
    }

    /**
     * Основной метод обработки сделки после добавления.
     * Проверяет условия (источник, наличие CASCANA_ID, код услуги),
     * извлекает телефон, формирует параметры запроса,
     * кодирует ID сделки в Base62, формирует сообщение и отправляет
     * либо SMS (для очного обслуживания), либо сообщение в чат задачи (для ЛК).
     *
     * Запуск по событию
     *
     * @param array $arFields Параметры сделки
     * @return void
     */
    public static function RequesterOnAfterCrmDealAdd($arFields)
    {
        //UF_CRM_DEAL_CASCANA_ID
        //self::baclog($arFields, '$arFields ---RequesterOnAfterCrmDealAdd');
        if ($arFields['SOURCE_ID'] != self::OCHNOYE_OBSLUZHIVANIYE
            || empty($arFields['UF_CRM_DEAL_CASCANA_ID'])
            || !in_array($arFields['UF_CRM_1615483178917'], ['ЭЭ ЮЛ', 'ТЭ ЮЛ'])) {
            return;
        }
        $phone = $arFields[self::phone];
        if (empty($phone)) {
            return;
            /* дополнитеьный поиск телефона на объекте и в контакте
             if($arFields['COMPANY_ID'] !=0 ){
                  $phone = self::CompanyID($arFields['COMPANY_ID'], '');
              }else{
                  $phone = self::CompanyID($arFields['COMPANY_ID'], $arFields['CONTACT_ID']);
              }*/
        }

        if (empty($arFields['CATEGORY_ID'])) {
            $arFields['CATEGORY_ID'] = (int)$arFields['CATEGORY_ID'];
        }

        if (($arFields['CATEGORY_ID'] !== 0 && empty($arFields['CATEGORY_ID'])) || empty($phone)) {
            return;
        }
        $textTheme = self::CheckedTheme($arFields['UF_CRM_THEME_OBRASHCHENIYA']);

        $param = [
            'ID_APPEAL' => $arFields['ID'], //Номер обращения
            'ID_TEMA_APPEAL' => $arFields['UF_CRM_THEME_OBRASHCHENIYA'],
            'TEMA_APPEAL' => $textTheme, //Тема обращения
            'SERVICE_CODE' => $arFields['UF_CRM_1615483178917'], //Код услуги
            'ISTOCHNIK' => self::source($arFields['SOURCE_ID']), //Источник
            'ISPOLNITEL' => '', //Исполнитель
            'token' => self::token
        ];

        $number = self::Base62encode($arFields['ID']);
        // $paramsLink = ['number' => $arFields['ID']];
        // $queryString = http_build_query($paramsLink);
        // $number = self::base64url_encode($queryString);

        if ($arFields['SOURCE_ID'] == self::OCHNOYE_OBSLUZHIVANIYE) {
            $message = self::textSMS . ' ' . self::urlHostSuit . '/ul~' . $number . ' ';

            $paramSms = [
                'phone' => $phone,
                'message' => $message,
                'idDeal' => $arFields['ID'],
                'send_method' => 'СМС'
            ];

            self::SenderParamSuit($param);
            self::SendSms($paramSms);
        }

        if ($arFields['SOURCE_ID'] == self::LICHNYY_KABINET_UL) {
            $message = self::textSMS_TASK . ' ' . self::urlHostSuit . '/ul~' . $number . ' ';

            $taskId = self::getTaskDeal($arFields['ID']);
            if ($taskId) {
                self::addMessenger($taskId, $message);
            }
        }
    }

    /**
     * Отправляет сообщение в чат задачи.
     * Сначала получает ID чата по задаче, затем отправляет сообщение.
     *
     * @param int $taskId ID задачи
     * @param string $message Текст сообщения
     * @return mixed Результат добавления сообщения в чат (см. CIMMessenger::Add)
     */
    public static function addMessenger($taskId, $message)
    {
        if (!Loader::includeModule('im')) {
            die('Модуль im не установлен или недоступен');
        }
        $chatId = CIMChat::GetEntityChat('TASKS_TASK', $taskId);

        $addResult = CIMMessenger::Add([
            'TO_CHAT_ID' => $chatId,
            'FROM_USER_ID' => $message,
            'MESSAGE' => "test",
            'SKIP_USER_CHECK' => 'Y'
        ]);

        var_dump($addResult);
        return $addResult;
    }

    /**
     * Находит задачу, привязанную к сделке через пользовательское поле UF_CRM_TASK.
     *
     * @param int $dealId ID сделки
     * @return int|null ID задачи или null, если задача не найдена
     */
    public static function getTaskDeal($dealId): ?int
    {
        Loader::includeModule('tasks');
        Loader::includeModule('crm');

        $task = TaskTable::getList([
            'filter' => [
                '=UF_CRM_TASK' => 'D_' . $dealId,
            ],
            'select' => ['ID'],
            'order' => ['ID' => 'ASC'],
            'limit' => 1,
        ])->fetch();

        $taskId = $task['ID'] ?? null;

        return $taskId;
    }

    /**
     * Кодирует строку в base64 и заменяет символы +, /, = на -, _, ''.
     *
     * @param string $data Исходные данные для кодирования
     * @return string URL-безопасная строка в формате base64
     */
    public static function base64url_encode($data)
    {
        $base64 = base64_encode($data);
        // Делаем base64 URL-безопасным
        return str_replace(['+', '/', '='], ['-', '_', ''], $base64);
    }

    /**
     * Поиск телефона в контакте, привязанном к компании, либо в указанном контакте.
     *
     * @param int $ID ID компании
     * @param int|null $contactID ID контакта (если компания не указана)
     * @return false|string Номер телефона или false при ошибке
     */
    public static function CompanyID($ID, $contactID = null)
    {
        // Подключаем модуль CRM
        if (!Loader::includeModule('crm')) {
            self::baclog("CRM module not found", 'ERROR');
            return false;
        }
        // $company = CCrmCompany::GetListEx([],['ID'=>$ID,'CHECK_PERMISSIONS'=>'N'], false, false,['UF_*', 'ADDRESS'],false);
        if ($ID != 0) {
            $contactIDs = ContactCompanyTable::getCompanyContactIDs($ID);
            $contactIDs = $contactIDs[0];
        } else {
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
        $phone = '';
        while ($arCont = $dbCont->Fetch()) {
            //$arCont["VALUE"] там значение
            if ($arCont['VALUE']) {
                $phone = $arCont['VALUE'];
            }
        }
        return $phone;
    }

    /**
     * Отправляет SMS с защитой от частых вызовов (минимальный интервал 20 секунд).
     *
     * @param array $arParam Параметры для отправки SMS
     * @return false|void Возвращает false при слишком частых вызовах,
     *                    иначе инициирует отправку через Massengers::SendSms
     */
    public static function SendSms($arParam)
    {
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

    /**
     * Отправляет POST-запрос на внешний URL (константа urlSuit) через метод sendPostData.
     *
     * @param array $param Параметры запроса
     * @return void
     */
    public static function SenderParamSuit($param)
    {
        self::sendPostData(self::urlSuit, $param);
    }

    /**
     * Выполняет POST-запрос с помощью cURL.
     * функция для передачи данных между хостами
     *
     * @param string $url URL для запроса
     * @param array $data Данные для отправки
     * @return array Ассоциативный массив с ключами:
     *               - success (bool) – успешен ли запрос
     *               - http_code (int) – HTTP-код ответа
     *               - response (string) – тело ответа
     *               - error (string) – ошибка cURL
     */
    public static function sendPostData($url, $data)
    {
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
     * Получает список всех статусов типа "SOURCE" из CRM.
     *
     * @return array Массив всех источников (статусов)
     */
    public static function getAll()
    {
        Loader::includeModule('crm');
        return CCrmStatus::GetStatus('SOURCE');
    }

    /**
     * Возвращает название источника по его ID.
     *
     * @param string $id Идентификатор источника
     * @return string Название источника или 'Неизвестный источник'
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
     * Получает название темы обращения по её ID из инфоблока self::iblocktheme.
     *
     * @param int $idTheme ID элемента инфоблока с темами
     * @return string|null Название темы или null, если тема не найдена
     */
    public static function CheckedTheme($idTheme)
    {
        CModule::IncludeModule('iblock');
        $iblock = self::iblocktheme;
        $arSelect = array("ID", "IBLOCK_ID", "NAME", "PROPERTY_*");
        $arFilter = array("IBLOCK_ID" => IntVal($iblock), "ID" => $idTheme);
        $res = CIBlockElement::GetList(array(), $arFilter, false, array("nPageSize" => 1), $arSelect);
        $arResIblock = [];
        while ($ob = $res->GetNextElement()) {
            $arResIblock = $ob->GetFields();
        }
        if (!empty($arResIblock)) {
            return $arResIblock['NAME'];
        }
    }


    /**
     * Добавляет комментарий в таймлайн сделки.
     *
     * @param int $dealId ID сделки
     * @param string $text Текст комментария
     * @return bool true в случае успешного добавления комментария, false при ошибке
     */
    public static function addCommentDeal($dealId, $text)
    {
        try {
            // Проверяем обязательные параметры
            if (empty($dealId) || empty($text)) {
                self::baclog("Empty parameters: dealId=$dealId, text=" . substr($text, 0, 50), 'ERROR');
                return false;
            }
            // Подключаем модуль CRM
            if (!Loader::includeModule('crm')) {
                self::baclog("CRM module not found", 'ERROR');
                return false;
            }
            $authorID = '3073';
            $settings = array('HAS_FILES' => 'N');
            // Очищаем текст
            $text = str_replace("<br>", " ", $text);
            $cleanedText = $text;

            // Создаем запись в таймлайне
            $entryID = CommentEntry::create([
                'TEXT' => $cleanedText,
                'SETTINGS' => $settings,
                'AUTHOR_ID' => $authorID,
                'BINDINGS' => [[
                    'ENTITY_TYPE_ID' => CCrmOwnerType::Deal,
                    'ENTITY_ID' => $dealId
                ]]
            ]);

            if (!$entryID) {
                self::baclog("Не удалось создать запись комментария", 'ERROR');
                return false;
            }

            // self::baclog("ID: $entryID", 'SUCCESS');

            // Обновляем биндинг
            $resultUpdating = TimelineBindingTable::update(
                [
                    'OWNER_ID' => $entryID,
                    'ENTITY_ID' => $dealId,
                    'ENTITY_TYPE_ID' => CCrmOwnerType::Deal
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

        } catch (Exception $e) {
            // В случае ошибки тоже снимаем блокировку

            self::baclog("Exception in addCommentDeal: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    /**
     * Кодирует целое число в систему счисления Base62.
     *
     * @param int|string $number Число для кодирования
     * @return false|string Строка в Base62 или false при ошибке
     */
    public static function Base62encode($number)
    {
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

    /**
     * Декодирует строку Base62 обратно в число.
     *
     * @param string $data Строка в кодировке Base62
     * @return false|int Исходное число или false при ошибке
     */
    public static function Base62decode($data)
    {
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

    /**
     * Пишет данные в лог-файл /local/log/services/smsInfo/smsInfo-дата.log.
     *
     * @param mixed $arResIblock Данные для записи в лог
     * @param string|null $nameLog Метка/название для лога
     * @return void
     */
    public static function baclog($arResIblock, $nameLog = null)
    {
        $log = "\n------------------------\n";
        $log .= print_r($arResIblock, 1);
        $log .= "\n------------------------\n";
        file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/local/log/services/smsInfo/smsInfo-' . date('d.m.Y') . '.log', date('d.m.Y H:i:s') . ' - ' . $nameLog . ' = ' . $log,
            FILE_APPEND);
    }

}