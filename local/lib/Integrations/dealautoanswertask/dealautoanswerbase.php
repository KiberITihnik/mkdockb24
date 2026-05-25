<?php

namespace Local\Integrations\DealAutoAnswerTask;

use Bitrix\Main;
use Bitrix\Crm\Service;
use Bitrix\Main\Type\Date;
use Local\Integrations\Tools;

class DealAutoAnswerBase
{
    const LOGS_MAIN_URL = CS_PATH_BITRIX_ROOT . '/local/log/integrations/dealautoanswertask';
    const LOGS_BASE_FILE_NAME = '/answersend';

    const EMAIL_KEY = 'EMAIL';
    const PHONE_KEY = 'PHONE';
    const PHONE_UUID = 'UUID';
    const EMAIL_EMPTY_TEMPLATE = 'Не заполнено';

    const NUMBER_MAILING_FOR_ALL = 'all';

    const LOG_DATE_FORMAT = 'd.m.Y H:i:s';

    const MS_AUTO_ANSWER_SIGN = "\n\nВаш «Уралэнергосбыт»\nwww.uralsbyt.ru";
    const MS_COMMENT_OK = 'Клиенту [B]отправлено[/B] сообщение с информацией о задаче';
    const MS_COMMENT_NO_CONTACT_DATA = 'Сообщение клиенту с информацией о задаче не доставлено, [B]не найдена контактная информация[/B].' .
    ' Причина: [U]отсутствие[/U] эл. почты и номера телефона, либо телефон некорректного формата';
    const MS_COMMENT_FETCH_ERROR = 'Сообщение клиенту с информацией о задаче не доставлено, [B]ошибка отправки[/B].' .
    ' Причина: [U]при отправке[/U] произошла ошибка. Данные для отправки: ';

    protected static $logger;
    protected static $isDeepContactInfoSearch;
    protected static $arStatusAutoanswer;
    protected static $arSendedTexts = [];

    public function __construct()
    {
        $logFile = self::LOGS_MAIN_URL . self::LOGS_BASE_FILE_NAME;
        self::$logger = new Tools\Loggers\LogToFile($logFile);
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
        self::$arStatusAutoanswer = Tools\Fields\EnumFieldService::getAllXmlAndIdKeys(CS_UF_DEAL_STATUS_AUTOANSWER_TASK);

        $dealsByConditions = static::getDealsByAutoAnswerConditions();
        self::$logger->logData('All interested Deals:', $dealsByConditions);

        $dealsWithEmail = [];
        $dealsWithPhone = [];

        foreach ($dealsByConditions as $dealData) {
            $dealId = $dealData['ID'];
            $arContactInfo = self::getContactEmailAndPhone($dealId);

            $isAnyContactData = (isset($arContactInfo) && count($arContactInfo) > 0);
            if (!$isAnyContactData) {
                self::caseErrorContactNoAnyData($dealId);
                continue;
            }

            $hasEmail = (isset($arContactInfo[self::EMAIL_KEY]) && count($arContactInfo[self::EMAIL_KEY]) > 0);
            if ($hasEmail) {
                $dealsWithEmail[$dealId] = [
                    'EMAIL' => $arContactInfo[self::EMAIL_KEY][0],
                    'DEADLINE' => $dealData['DEADLINE'] ?? '',
                ];
                continue;
            }

            $hasPhone = (isset($arContactInfo[self::PHONE_KEY]) && count($arContactInfo[self::PHONE_KEY]) > 0);
            if ($hasPhone) {
                $dealsWithPhone[$dealId] = [
                    self::PHONE_KEY => $arContactInfo[self::PHONE_KEY][0],
                    self::PHONE_UUID => null,
                    'DEADLINE' => $dealData['DEADLINE'] ?? '',
                ];
            }
        }
        unset($dealId);

        self::$logger->logData('Deals with Email:', array_keys($dealsWithEmail));
        self::$logger->logData('Deals with Phone:', array_keys($dealsWithPhone));

        $noAnsweredDeals = [];

        if (!empty($dealsWithEmail)) {
            self::$logger->logData('Start sending all Email answers by Bitrix');
            foreach ($dealsWithEmail as $dealId => $dealData) {            // Send all Email answers by Bitrix template
                $res = self::sendEmailAutoAnswer($dealId, $dealData['EMAIL'], $dealData['DEADLINE']);
                if ($res === false) {
                    self::caseErrorSendAutoAnswer($dealId, $dealData['EMAIL']);
                    $noAnsweredDeals[] = $dealId;
                }
            }
            unset($email);
            self::$logger->logData('End sending all Email answers by Bitrix template'.PHP_EOL);
        }

        if (!empty($dealsWithPhone)) {
            self::$logger->logData('Start of register all sms messages');
            foreach ($dealsWithPhone as $dealId => $phoneData) {        // Register all sms messages, save its uuid
                $phone = $phoneData[self::PHONE_KEY];
                $res = self::sendPhoneAutoAnswer($dealId, $phone, $phoneData['DEADLINE']);
                if ($res === false) {
                    self::caseErrorSendAutoAnswer($dealId, $phone);
                    $noAnsweredDeals[] = $dealId;
                    continue;
                } else {
                    self::updateSomeDataOfDealAndTask($dealId, $phone);
                }
                self::$logger->logData("($phone)");
            }
        }

        self::$logger->logData('No answered Deals:', $noAnsweredDeals);
        self::$logger->logData('End work to Deal Auto Answer, all is Ok');
    }


    protected static function setDeepContactInfoSearch()
    {
        return false;
    }

    protected static function getDealsByAutoAnswerConditions()
    {
        return [];
    }

    protected static function getDealsWithTaskDeadline()
    {
        $selectedDeals = [];

        $tasksWithDeadline = \Bitrix\Tasks\Internals\TaskTable::getList(
            [
                'filter' => [
                    'ZOMBIE' => 'N',
                    '>DEADLINE' => (new Date())->format('d.m.Y') . ' 00:00:00',
                ],
                'select' => ['ID', 'DEADLINE']
            ]
        )->fetchAll();

        foreach ($tasksWithDeadline as $t) {
            $taskItem = new \Bitrix\Tasks\Item\Task($t['ID'], CS_USER_ADMIN_ID);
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

            if (!isset($selectedDeals[$dealId])) {
                $selectedDeals[$dealId] = [
                    'TASK_ID' => $t['ID'],
                    'DEADLINE' => $t['DEADLINE']
                ];
            }
        }

        return $selectedDeals;
    }

    protected static function getContactEmailAndPhone($dealId)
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

    protected static function getFirstEntityByContactIDs($contactIDs = [], $entity = '')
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

    protected static function sendEmailAutoAnswer($dealId, $email, $deadline = '')
    {
        if (!isset($email)) return false;

        $fields = [
            'NUMBER' => $dealId,
            'DEADLINE' => $deadline,
            'EMAIL_TO' => $email,
        ];

        if (!empty($deadline)) {
            $fields['DEADLINE'] = $deadline;
        }

        $res = \Bitrix\Main\Mail\Event::send(array(
            'EVENT_NAME' => static::BITRIX_TEMPLATE_AUTO_ANSWER,
            'LID' => 's1',
            'C_FIELDS' => $fields,
        ));

        if (!$res->isSuccess()) return false;

        self::$arSendedTexts[$dealId] = str_replace(
            ['#NUMBER#', '#DEADLINE#'],
            [$dealId, $deadline],
            static::MS_COMMENT_OK
        );

        self::updateSomeDataOfDealAndTask($dealId, $email);
        return true;
    }

    protected static function sendPhoneAutoAnswer($dealId, $phone, $deadline = '')
    {
        if (!isset($phone)) return false;

        $text = str_replace(['#NUMBER#', '#DEADLINE#'], [$dealId, $deadline], static::MS_AUTO_ANSWER) . self::MS_AUTO_ANSWER_SIGN;

        try {
            $res = \SendMassengers\Massengers::SendSms([
                'send_method' => 'sms',
                'idDeal' => $dealId,
                'phone' => $phone,
                'message' => $text,
                'api_key' => 'bitrfeedbackul'
            ]);
        } catch (\Exception $e) {
            self::$logger->logData("EXCEPTION CRITICAL: " . $e->getMessage());
            return false;
        }
        if (empty($res)) return false;

        $res = json_decode($res, true);

        self::$arSendedTexts[$dealId] = $text;

        return (isset($res['status']) && in_array(strtolower($res['status']), ['queued', 'ok', 'success', 'sent']))
            || (isset($res['result']['status']['code']) && $res['result']['status']['code'] === 0);
    }

    protected static function updateDealAutoAnswerStatus($dealId, $status)
    {
        $dealFactory = Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $dealItem = $dealFactory->getItem($dealId);

        if (!isset($dealItem)) {
            self::$logger->logData('Error! Can not find Deal with ID='.$dealId);
            return;
        }

        $dealItem->set(CS_UF_DEAL_STATUS_AUTOANSWER_TASK, $status);
        $res = $dealItem->save(true);

        if (!$res) self::$logger->logData('Error! Can not save status AutoAnswer at Deal with ID='.$dealId);
    }

    protected static function createComment($dealId, $comment, $userID = 1)
    {
        return \Bitrix\Crm\Timeline\CommentEntry::create(
            array(
                'TEXT' => $comment,
                'FILES' => [],
                'SETTINGS' => ['HAS_FILES' => 'N'],
                'AUTHOR_ID' => $userID,
                'BINDINGS' => [['ENTITY_TYPE_ID' => \CCrmOwnerType::Deal, 'ENTITY_ID' => $dealId]]
            )
        );
    }

    protected static function updateSomeDataOfDealAndTask($dealId, $data)
    {
        $comment = (self::$arSendedTexts[$dealId]??'')." ($data)";
        $res = self::createComment($dealId, $comment);
        if ($res === false) self::$logger->logData('Error! Can not add a new comment to deal with ID='.$dealId);

        self::updateDealAutoAnswerStatus($dealId, self::$arStatusAutoanswer[CS_LI_STATUS_AUTOANSWER_XML_SUCCESS]);
        self::$logger->logData("Success. Deal: $dealId - ($data)");
    }

    protected static function caseErrorContactNoAnyData($dealId)
    {
        $res = self::createComment($dealId, self::MS_COMMENT_NO_CONTACT_DATA);
        if ($res === false) self::$logger->logData('Error! Can not add a new comment to deal with ID='.$dealId);

        self::updateDealAutoAnswerStatus($dealId, self::$arStatusAutoanswer[CS_LI_STATUS_AUTOANSWER_XML_ERROR_DATA]);
        self::$logger->logData("Error! Deal: $dealId - No contact data");
    }

    protected static function caseErrorSendAutoAnswer($dealId, $data, $status = null)
    {
        $res = self::createComment($dealId, self::MS_COMMENT_FETCH_ERROR." ($data)");
        if ($res === false) self::$logger->logData('Error! Can not add a new comment to deal with ID='.$dealId);

        self::updateDealAutoAnswerStatus($dealId, self::$arStatusAutoanswer[CS_LI_STATUS_AUTOANSWER_XML_ERROR_SEND]);
        $message = "Error... Deal: $dealId - ($data)";
        if ($status !== null) $message .= ", $status";
        self::$logger->logData($message);
    }

    protected static function getConditionsFromLists(int $numberMailing)
    {
        if (!Main\Loader::includeModule('iblock')) {
            return [];
        }

        $numberEnum = [];
        $dbRes = \Bitrix\Iblock\PropertyEnumerationTable::getList([
            'filter' => ['XML_ID' => [self::NUMBER_MAILING_FOR_ALL, $numberMailing]],
            'select' => ['ID', 'XML_ID']
        ]);
        while ($arRes = $dbRes->fetch()) {
            $numberEnum[$arRes['XML_ID']] = $arRes['ID'];
        }

        $dbRes = \Bitrix\Iblock\Elements\ElementMailingConditionsTable::getList([
            'select' => [
                'ID',
                'SERVICE_CODE_' => 'SERVICE_CODE.VALUE',
                'THEME_' => 'THEME.VALUE',
                'SOURCE_' => 'SOURCE.VALUE',
                'NUMBER_MAILING_' => 'NUMBER_MAILING.VALUE',
                'EXCLUDE_' => 'EXCLUDE.VALUE',
            ],
            'filter' => [
                'NUMBER_MAILING.VALUE' => $numberEnum
            ],
        ]);

        $result = [];
        while ($arRes = $dbRes->fetch()) {
            if (empty($result[$arRes['ID']])) {
                $result[$arRes['ID']] = [
                    'SERVICE_CODES' => [],
                    'SOURCES' => [],
                    'THEMES' => [],
                    'EXCLUDE' => !empty($arRes['EXCLUDE_']),
                    'FOR_ALL' => ($arRes['NUMBER_MAILING_'] == $numberEnum[self::NUMBER_MAILING_FOR_ALL]),
                    'NUMBER_MAILING_' => $arRes['NUMBER_MAILING_'],
                ];
            }

            $result[$arRes['ID']]['SERVICE_CODES'][$arRes['SERVICE_CODE_']] = $arRes['SERVICE_CODE_'];
            $result[$arRes['ID']]['SOURCES'][$arRes['SOURCE_']] = $arRes['SOURCE_'];
            $result[$arRes['ID']]['THEMES'][(int)$arRes['THEME_']] = (int)$arRes['THEME_'];
        }

        return $result;
    }

    protected static function getFilterFromLists(int $numberMailing)
    {
        $conditions = self::getConditionsFromLists($numberMailing);
        $filter =
        $filterInclude =
        $filterExclude = [];

        foreach ($conditions as $condition) {
            if (empty($condition['SERVICE_CODES']) && empty($condition['SOURCES']) && empty($condition['THEMES'])) {
                continue;
            }

            $subFilter = [];

            if (!$condition['EXCLUDE']) {
                if (!empty($condition['SERVICE_CODES'])) {
                    $subFilter[CS_UF_DEAL_SERVICE_CODE] = $condition['SERVICE_CODES'];
                }
                if (!empty($condition['THEMES'])) {
                    $subFilter[CS_UF_DEAL_THEME_DEAL] = $condition['THEMES'];
                }
                if (!empty($condition['SOURCES'])) {
                    $subFilter['SOURCE_ID'] = $condition['SOURCES'];
                }

                if ($condition['FOR_ALL']) {
                    $filter[] = $subFilter;
                } else {
                    $filterInclude[] = $subFilter;
                }
            } else {
                if (!empty($condition['SERVICE_CODES'])) {
                    $subFilter['!'.CS_UF_DEAL_SERVICE_CODE] = $condition['SERVICE_CODES'];
                }
                if (!empty($condition['THEMES'])) {
                    $subFilter['!'.CS_UF_DEAL_THEME_DEAL] = $condition['THEMES'];
                }
                if (!empty($condition['SOURCES'])) {
                    $subFilter['!SOURCE_ID'] = $condition['SOURCES'];
                }

                if ($condition['FOR_ALL']) {
                    $filter[] = $subFilter;
                } else {
                    $filterExclude[] = $subFilter;
                }
            }
        }

        if (count($filterInclude) > 0) {
            if (count($filterInclude) > 1) {
                $filterInclude['LOGIC'] = 'OR';
                $filter[] = $filterInclude;
            } else {
                $filterInclude = current($filterInclude);
                foreach ($filterInclude as $key => $item) {
                    $filter[$key] = $item;
                }
            }
        }

        if (count($filterExclude) > 0) {
            if (count($filterExclude) > 1) {
                $filterExclude['LOGIC'] = 'AND';
                $filter[] = $filterExclude;
            } else {
                $filterExclude = current($filterExclude);
                foreach ($filterExclude as $key => $item) {
                    $filter[$key] = $item;
                }
            }
        }

        return $filter;
    }

    protected static function getDefaultFilter()
    {
        return [
            [
                'LOGIC' => 'OR',
                '!'.CS_UF_DEAL_EMAIL_OF_CLIENT => false,
                '!'.CS_UF_DEAL_EMAIL_OF_CLIENT_WITH_IE => false,
                '!'.CS_UF_DEAL_PHONE_OF_CLIENT => false,
            ],
            '!'.CS_UF_DEAL_ABOUT_TASK_BACK_OFFICE => false,
             CS_UF_DEAL_STATUS_AUTOANSWER_TASK => false,
            'CATEGORY_ID' => 0,
            'IS_WORK' => 1,
            '>DATE_CREATE' => (new Date())->format('d.m.Y').' 00:00:00',
            '<=DATE_CREATE' => (new Date())->format('d.m.Y').' 23:59:59',
        ];
    }
}

