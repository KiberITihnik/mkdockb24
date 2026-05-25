<?php

namespace Local\Integrations\DealAutoAnswer;

use Bitrix\Main;
use Bitrix\Crm\Service;
use Local\Integrations\Tools;


class DealAutoAnswer
{
    const LOGS_MAIN_URL = CS_PATH_BITRIX_ROOT . '/local/log/integrations/dealautoanswer';
    const LOGS_BASE_FILE_NAME = '/answersend';

    const TASK_DAYS_TO_DEADLINE_FOR_SELECT = 1;
    const TASK_MOVE_DEADLINE_OFFSET_DAYS = 9;

    const EMAIL_KEY = 'EMAIL';
    const PHONE_KEY = 'PHONE';
    const PHONE_UUID = 'UUID';
    const EMAIL_EMPTY_TEMPLATE = 'Не заполнено';
    const VIBER_MESSAGE_STATUS_DELIVERED = ['delivered', 'read', 'reply'];
    const VIBER_DELAY_TO_CHECK_STATUSES = 10 * 60;

    const LOG_DATE_FORMAT = 'd.m.Y H:i:s';

    const AR_DEAL_THEMES_TO_ANSWER =
        [
            '3128963',          // ТЭ ФЛ Заключение, Расторжение, Переоформление, Разделение, Выдача договора
            '3098658',          // Показания ПУ прием
            '3128950',          // АКТ безучетного потребления, в т.ч. Перерасчёты
            '3098664',          // Тариф заявление на смену
            '3098665',          // Претензии о задолженности (досудебные)
            '3098666',          // Сумма к оплате
            '3098667',          // Реструктуризация долга
            '3098669',          // Поиск оплаты
            '3098670',          // Перенос оплаты
            '3098671',          // Возврат оплаты
            '3098655',          // Банкротство ФЛ
            '3098673',          // Качество поставки
            '3128962',          // ЭЭ ФЛ Заключение,  Расторжение, Переоформление, Разделение, Выдача договора
            '3128940',          // Внесение изменений в базу данных
            '3128947',          // Бытовое начисление, в т.ч. Перерасчёты
            '3128948',          // ОДН, в т.ч. Перерасчёты
            '3128949',          // Пеня, в т.ч. Перерасчёты
            '3128973',          // Возврат/перенос денежных средств
//            '3128978',          // ФЛ Взыскание: Ограничение/уведомление  (убрано согласно ITIL - 67294)
            '3128957',          // Справки выдача
            '3128961',          // Ненадлежащий должник
            '3311682',          // Передача документов по ГВС
        ];

    const BITRIX_TEMPLATE_AUTO_ANSWER = 'TASK_ADD_AUTO_ANSWER';
    const MS_VIBER_AUTO_ANSWER = 'Добрый день! Для подготовки ответа требуется дополнительное время.'.
        ' Ответ будет направлен не позднее 30 календарных дней с даты обращения.';

    const MS_TASK_COMMENT_OK = 'Потребителю [B]направлен[/B] автоответ следующего содержания: «'.
                                        self::MS_VIBER_AUTO_ANSWER.'»';
    const MS_TASK_COMMENT_NO_CONTACT_DATA = 'Направить автоответ на запрос потребителя [B]не удалось.[/B]' .
    ' Причина: [U]отсутствие[/U] эл. почты и номера телефона.';
    const MS_TASK_COMMENT_FETCH_ERROR = 'Направить автоответ на запрос потребителя [B]не удалось.[/B]' .
    ' Причина: [U]при отправке[/U] произошла ошибка. Данные для отправки: ';

    private static $logger;
    private static $svViber;
    private static $isDeepContactInfoSearch;
    private static $isActiveServiceViber;
    private static $arStatusAutoanswer;


    public function __construct()
    {
        $logFile = self::LOGS_MAIN_URL . self::LOGS_BASE_FILE_NAME;
        self::$logger = new Tools\Loggers\LogToFile($logFile);

        self::$svViber = new Tools\Messengers\ViberService();
    }


    public function execute()
    {
        self::$logger->logData('Start work to Deal Auto Answer');
        Tools\Files\FileService::createDirectoryPool([self::LOGS_MAIN_URL]);

        if (!\Bitrix\Main\Loader::includeModule("crm") ||
            !\Bitrix\Main\Loader::includeModule("tasks")) {
            self::$logger->logData('Can not include some CRM modules...', [], true);
            return false;
        }

        self::$isDeepContactInfoSearch = self::setDeepContactInfoSearch();
        self::$isActiveServiceViber = self::checkActivityServiceViber();
        if (!self::$isActiveServiceViber) {
            self::$logger->logData('Service Viber - is NOT active now !!!'.PHP_EOL);
        }
        self::$arStatusAutoanswer = Tools\Fields\EnumFieldService::getAllXmlAndIdKeys(CS_UF_DEAL_STATUS_AUTOANSWER);

        $dealsByConditions = self::getDealsByAutoAnswerConditions();
        self::$logger->logData('All interested Deals:', $dealsByConditions);

        $dealsWithEmail = [];
        $dealsWithPhone = [];

        foreach ($dealsByConditions as $dealId) {
            $arContactInfo = self::getContactEmailAndPhone($dealId);

            $isAnyContactData = (isset($arContactInfo) && count($arContactInfo) > 0);
            if (!$isAnyContactData) {
                self::caseErrorContactNoAnyData($dealId);
                continue;
            }

            $hasEmail = (isset($arContactInfo[self::EMAIL_KEY]) && count($arContactInfo[self::EMAIL_KEY]) > 0);
            if ($hasEmail) {
                $dealsWithEmail[$dealId] = $arContactInfo[self::EMAIL_KEY][0];
                continue;
            }

            $hasPhone = (isset($arContactInfo[self::PHONE_KEY]) && count($arContactInfo[self::PHONE_KEY]) > 0);
            if ($hasPhone && self::$isActiveServiceViber) {
                $dealsWithPhone[$dealId] = [self::PHONE_KEY => $arContactInfo[self::PHONE_KEY][0], self::PHONE_UUID => null];
            }
        }
        unset($dealId);

        self::$logger->logData('Deals with Email:', $dealsWithEmail);
        self::$logger->logData('Deals with Phone:', $dealsWithPhone);

        /*self::$logger->logData('Start of register all Viber messages');
        $noAnsweredDeals = [];
        $isSendedAnyMessage = false;
        foreach ($dealsWithPhone as $dealId => $phoneData) {        // Register all Viber messages, save its uuid
            $phone = $phoneData[self::PHONE_KEY];
            $res = self::sendPhoneAutoAnswer($phone);
            if ($res === false) {
                self::caseErrorSendAutoAnswer($dealId, $phone);
                $noAnsweredDeals[] = $dealId;
                continue;
            }
            $isSendedAnyMessage = true;
            $uuidViberMessage = $res['items'][0]['uuid'];
            $dealsWithPhone[$dealId][self::PHONE_UUID] = $uuidViberMessage;
            self::$logger->logData("($phone), ($uuidViberMessage)");
        }
        unset($phoneData);
        $sendToViberTimestamp = time();                             // Starting time of Viber workers
        self::$logger->logData('Timestamp end register all Viber messages (to sleep)'.PHP_EOL);*/

        self::$logger->logData('Start sending all Email answers by Bitrix');
        foreach ($dealsWithEmail as $dealId => $email) {            // Send all Email answers by Bitrix template
            $res = self::sendEmailAutoAnswer($dealId, $email);
            if ($res === false) {
                self::caseErrorSendAutoAnswer($dealId, $email);
                $noAnsweredDeals[] = $dealId;
                continue;
            }
        }
        unset($email);
        self::$logger->logData('End sending all Email answers by Bitrix template'.PHP_EOL);

        /*$timeToWaitOfViberWork = self::VIBER_DELAY_TO_CHECK_STATUSES - (time() - $sendToViberTimestamp);
        if ($isSendedAnyMessage) {
            self::$logger->logData("Sleep at $timeToWaitOfViberWork s, delay of delivery Viber messages");
            sleep($timeToWaitOfViberWork);
        }
        self::$logger->logData('End of sleep, start to check delivery Viber messages');

        foreach ($dealsWithPhone as $dealId => $phoneData) {        // Check of delivery all Viber messages, by its uuid
            $phone = $phoneData[self::PHONE_KEY];
            $uuid = $phoneData[self::PHONE_UUID];
            if ($uuid === null) continue;

            $message = self::$svViber->getMessageInfoByUuid($uuid);
            $status = $message['item']['status'];
            $isDelivered = (in_array($status, self::VIBER_MESSAGE_STATUS_DELIVERED));
            if ($isDelivered) {
                self::updateSomeDataOfDealAndTask($dealId, $phone);
            } else {
                self::caseErrorSendAutoAnswer($dealId, $phone, $status);
                $noAnsweredDeals[] = $dealId;
            }
        }
        unset($phoneData);
        self::$logger->logData('Finish to check all Viber messages status'.PHP_EOL);*/

        self::$logger->logData('No answered Deals:', $noAnsweredDeals);
        self::$logger->logData('End work to Deal Auto Answer, all is Ok');
    }


    private static function setDeepContactInfoSearch()
    {
        return false;
    }

    private static function checkActivityServiceViber()
    {
        return true;                // TODO real check of activity service
    }

    private static function getDealsByAutoAnswerConditions()
    {
        $dealsWithDeadline = self::getDealsWithTaskDeadline();
        $dealFactory = Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);

        $result = [];
        foreach ($dealsWithDeadline as $dealId) {
            $deal = $dealFactory->getItem($dealId)->getCompatibleData();
            $dealTheme = $deal[CS_UF_DEAL_THEME_DEAL];
            $dealStatus = $deal[CS_UF_DEAL_STATUS_AUTOANSWER];

            $isDealActive = ($deal['STAGE_SEMANTIC_ID'] === 'P');
            $isDealWithNeedTheme = in_array($dealTheme, self::AR_DEAL_THEMES_TO_ANSWER);
            $isDealAnswered = (isset($dealStatus) && $dealStatus != '');

            if ($isDealActive && $isDealWithNeedTheme && !$isDealAnswered) {
                $result[] = $deal['ID'];
            }
        }

        return $result;
    }

    private static function getDealsWithTaskDeadline()
    {
        $selectedDeals = [];
        $tasksWithDeadline = Tools\Tasks\TaskService::getTasksWithSomeDaysToDeadline(self::TASK_DAYS_TO_DEADLINE_FOR_SELECT);

        foreach ($tasksWithDeadline as $taskId) {
            $taskItem = new \Bitrix\Tasks\Item\Task($taskId, CS_USER_ADMIN_ID);
            if (!$taskItem) continue;
            $task = $taskItem->getData(['UF_CRM_TASK']);
            unset($taskItem);

            $dealId = null;
            foreach ($task['UF_CRM_TASK'] as $relation) {
                $parts = explode('_', $relation);
                $entity = $parts[0];
                $id     = $parts[1];
                if ($entity === 'D') {
                    $dealId = intval($id);
                    break;
                }
            }
            unset($relation);
            if ($dealId === null) continue;

            $isExistElement = in_array($dealId, $selectedDeals);
            if (!$isExistElement) {
                $selectedDeals[] = $dealId;
            }
        }

        return $selectedDeals;
    }

    private static function getContactEmailAndPhone($dealId)
    {
        $result = [];
        if (!isset($dealId) || intval($dealId) <= 0) return $result;

        $fields = Tools\Deals\DealService::getAllFieldsByDealId($dealId);

        $email = $fields[CS_UF_DEAL_EMAIL_OF_CLIENT];                // Deal Field 'Email of client'
        if (isset($email) && $email !== '' && $email !== self::EMAIL_EMPTY_TEMPLATE) {
            $result[self::EMAIL_KEY][] = $email;
            return $result;
        }

        $email = $fields[CS_UF_DEAL_EMAIL_OF_CLIENT_WITH_IE];       // Deal Field 'Email of client with IE'
        if (isset($email) && $email !== '' && $email !== self::EMAIL_EMPTY_TEMPLATE) {
            $result[self::EMAIL_KEY][] = $email;
            return $result;
        }

        if (self::$isDeepContactInfoSearch) {
            $contactIDs = Tools\Contacts\ContactService::getAllTheDealBindingContactIDs($dealId);
            rsort($contactIDs, SORT_NUMERIC);           // First contact - more new contact

            $res = self::getFirstEntityByContactIDs($contactIDs, self::EMAIL_KEY);
            if ($res !== false) return $res;                        // Check for even one find EMEIL
        }

        $phone = $fields[CS_UF_DEAL_PHONE_OF_CLIENT];                // Deal Field 'Phone of client'
        if (isset($phone) && $phone !== '') {
            $result[self::PHONE_KEY][] = $phone;
            return $result;
        }

        if (self::$isDeepContactInfoSearch) {
            $res = self::getFirstEntityByContactIDs($contactIDs, self::PHONE_KEY);
            if ($res !== false) return $res;                        // Check for even one find PHONE
        }

        return $result;
    }

    private static function getFirstEntityByContactIDs($contactIDs = [], $entity = '')
    {
        $entities = [self::EMAIL_KEY, self::PHONE_KEY];
        if (!isset($contactIDs) || count($contactIDs) <= 0) return false;
        if (!in_array($entity, $entities)) return false;

        $result = [];
        $isFind = false;
        foreach ($contactIDs as $contactId) {
            $data = false;
            if ($entity == self::EMAIL_KEY) $data = Tools\Contacts\ContactService::getFirstEmailByContactId($contactId);
            if ($entity == self::PHONE_KEY) $data = Tools\Contacts\ContactService::getFirstPhoneByContactId($contactId);

            if ($data !== false) {
                $isFind = true;
                $result[$entity][] = $data;
                break;
            }
        }
        if (!$isFind) return false;

        return $result;
    }

    private static function sendEmailAutoAnswer($dealId, $email)
    {
        if (!isset($email)) return false;

        $template = self::BITRIX_TEMPLATE_AUTO_ANSWER;
        $theme = 'В ответ на обращение №'.$dealId;
        $res = Tools\Mail\BitrixMailService::sendMailMessageByTemplateName($template, $theme, $email);
        if ($res === false) return false;

        self::updateSomeDataOfDealAndTask($dealId, $email);
        return true;
    }

    /*private static function sendPhoneAutoAnswer($phone)
    {
        if (!isset($phone)) return false;

        $res = self::$svViber->sendOneViberMessage($phone, self::MS_VIBER_AUTO_ANSWER);
        if ($res === false) return false;

        return $res;
    }*/

    private static function updateDealAutoAnswerStatus($dealId, $status)
    {
        $dealFactory = Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $dealItem = $dealFactory->getItem($dealId);

        if (!isset($dealItem)) {
            self::$logger->logData('Error! Can not find Deal with ID='.$dealId);
            return;
        }

        $dealItem->set(CS_UF_DEAL_STATUS_AUTOANSWER, $status);
        $res = $dealItem->save(true);

        if (!$res) self::$logger->logData('Error! Can not save status AutoAnswer at Deal with ID='.$dealId);
    }

    private static function updateSomeDataOfDealAndTask($dealId, $data)
    {
        $taskDeadlineMoveDays = self::TASK_MOVE_DEADLINE_OFFSET_DAYS;
        $taskId = Tools\Tasks\TaskService::getFirstTaskByParentDeal($dealId);

        $taskComment = self::MS_TASK_COMMENT_OK."  ($data)";
        $res = Tools\Comments\CommentService::createCommentByTaskId($taskId, $taskComment);
        if ($res === false) self::$logger->logData('Error! Can not add a new comment to Task with ID='.$taskId);
        $res = Tools\Tasks\TaskService::moveTaskDeadlineAtSomeDays($taskId, $taskDeadlineMoveDays, $highPriority = true);
        if ($res === false) self::$logger->logData('Error! Can not move Deadline of Task with ID='.$taskId);

        self::updateDealAutoAnswerStatus($dealId, self::$arStatusAutoanswer[CS_LI_STATUS_AUTOANSWER_XML_SUCCESS]);
        self::$logger->logData("Success. Deal: $dealId - ($data)");
    }

    private static function caseErrorContactNoAnyData($dealId)
    {
        $taskId = Tools\Tasks\TaskService::getFirstTaskByParentDeal($dealId);
        $res = Tools\Comments\CommentService::createCommentByTaskId($taskId, self::MS_TASK_COMMENT_NO_CONTACT_DATA);
        if ($res === false) self::$logger->logData('Error! Can not add a new comment to Task with ID='.$taskId);

        self::updateDealAutoAnswerStatus($dealId, self::$arStatusAutoanswer[CS_LI_STATUS_AUTOANSWER_XML_ERROR_DATA]);
        self::$logger->logData("Error! Deal: $dealId - No contact data");
    }

    private static function caseErrorSendAutoAnswer($dealId, $data, $status = null)
    {
        $taskId = Tools\Tasks\TaskService::getFirstTaskByParentDeal($dealId);
        $res = Tools\Comments\CommentService::createCommentByTaskId($taskId, self::MS_TASK_COMMENT_FETCH_ERROR." ($data) - $status");
        if ($res === false) self::$logger->logData('Error! Can not add a new comment to Task with ID='.$taskId);

        self::updateDealAutoAnswerStatus($dealId, self::$arStatusAutoanswer[CS_LI_STATUS_AUTOANSWER_XML_ERROR_SEND]);
        $message = "Error... Deal: $dealId - ($data)";
        if ($status !== null) $message .= ", $status";
        self::$logger->logData($message);
    }

}

