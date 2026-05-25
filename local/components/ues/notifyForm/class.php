<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Loader;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\UserGroupTable;
use Bitrix\Main\UserTable;
use Bitrix\Main\Mail\Event;
use Local\Tools\WebService\CurlWebService;

class NotifyFormComponent extends CBitrixComponent
{
    protected $vipGroupId = 93; //прод 93
    protected $requiredGroupId = 91; // прод 91
    private const LOG_DIR = "/local/log/components/notifyForm/";
    private $iblockId = 209; //битриксС5 201;
    private $doUvedomleniya = 'DO_UVEDOMLENIYA';
    private $tipUvedomleniya = 'TIP_UVEDOMLENIYA';
    private $ogranichivaemayaSistema = 'OGRANICHIVAEMAYA_SISTEMA';
    private $dataSozdaniya = 'DATA_SOZDANIYA';
    private $vremyaOkonchaniya = 'VREMYA_OKONCHANIYA';
    private $vremyaNachala = 'VREMYA_NACHALA';
    private $zayavitel = 'ZAYAVITEL';
    private $statusShkd = 'STATUS_SHKD';
    private $uidShkd = 'GUID_SHKD';
    const URL_SHKD = 'http://10.88.42.13:5300/'; //тест
    const METHOD_SHKD_CREATEMESSAGE = 'api/v1/herald/CreateMessage';
    const METHOD_SHKD_MESSAGECOMPLETED = 'api/v1/herald/MessageCompleted';
    const METHOD_SHKD_MESSAGEINFO = 'api/v1/herald/MessageInfo';
    const METHOD_LIST_MESSAGES = 'api/v1/herald/ListMessages';
    const EMAIL_EVENT_NAME = "FORM_EMAIL_BUL";

    const SYSTEM_USLUGA = [
        "byul" => "БЮЛ" //если систем будет много потом вынести в БД
    ];

    public function executeComponent()
    {
        global $USER;

        Extension::load([
            'ui.bootstrap4',
            'ui.confetti'
        ]);

        $userName = $USER->IsAuthorized() ? $USER->GetFullName() : "Гость";
        $userId = $USER->IsAuthorized() ? $USER->GetID() : 0;
        $currentDate = date("d.m.Y H:i:s");

        $hasAccess = false;
        if ($USER->IsAuthorized()) {
            $userGroupIds = UserTable::getUserGroupIds($userId);
            if (in_array($this->vipGroupId, $userGroupIds)) {
                $hasAccess = true;
            }
        }

        $this->writeLog("Component execution started by user: {$userName} (ID: {$userId}). Has access: " . ($hasAccess ? 'true' : 'false'));
        if ($_SERVER["REQUEST_METHOD"] === "POST" && check_bitrix_sessid() && $hasAccess) {
            $this->writeLog("POST request received. Processing form data.");
            $this->processForm($_POST, $userName, $userId);

        } elseif ($_SERVER["REQUEST_METHOD"] === "POST" && !$hasAccess) {
            $this->writeLog("POST request received but user {$userName} (ID: {$userId}) does not have required access. Form not processed.");
        }

        $this->arResult = [
            "USER_NAME" => $userName,
            "USER_ID" => $userId,
            "DATE" => $currentDate,
            "HAS_ACCESS" => $hasAccess
        ];

        $this->includeComponentTemplate();
    }

    /**
     * Обработка формы и рассылка писем сотрудникам группы
     * @param array $data Данные из POST-запроса
     * @param string $userName Имя текущего пользователя
     */
    protected function processForm($data, $userName, $userId)
    {
        global $APPLICATION;
        $this->writeLog("start processed");

        $generateData = [
            'userName' => $userName,
            'dateCreate' => htmlspecialcharsbx($data["DATE_CREATE"]),
            'startTime' => htmlspecialcharsbx($data["START_TIME"]),
            'endTime' => htmlspecialcharsbx($data["END_TIME"]),
            'endTimeText' => !empty($data["NO_LIMIT"]) ? "до уведомления" : htmlspecialcharsbx(htmlspecialcharsbx($data["END_TIME"])),
            'noLimit' => !empty($data["NO_LIMIT"]),
            'reason' => htmlspecialcharsbx($data["REASON"]),
            'limitedSystem' => self::SYSTEM_USLUGA[$data["SYSTEM"]] ?? "",
            'uidSchd' => $data['UID_SCHD'],
            'notifyType' => !empty($data['UID_SCHD']) ? "Разрешена" : "Запрещена",
            'subject' => isset(self::SYSTEM_USLUGA[$data["SYSTEM"]]) ? "Работа в " . self::SYSTEM_USLUGA[$data["SYSTEM"]]
                : "Работа (система не указана)",
            "tipUvedomleniya" => (empty($data['UID_SCHD'])) ? "ban_work" : "resolve_work",
            'userId' => $userId
        ];

        Loader::includeModule('main');
        $users = UserGroupTable::getList([
            'filter' => [
                'GROUP_ID' => $this->requiredGroupId,
                'USER.ACTIVE' => 'Y',
            ],
            'select' => [
                'EMAIL' => 'USER.EMAIL',
            ],
        ]);

        $recipients = [];
        while ($user = $users->fetch()) {
            if (!empty($user['EMAIL'])) {
                $recipients[] = $user['EMAIL'];
            }
        }

        if (empty($recipients)) {
            $this->writeLog("No active users found in group ID {$this->requiredGroupId} with email addresses. No emails sent.");
            return;
        }

        $this->writeLog("Attempting to send email to recipients: " . implode(", ", $recipients));

        $webService = new CurlWebService();
        $webService->setHeader('Content-Type', 'application/json');
        $webService->setUserAgent('MyAwesomeApp/1.0 (PHP)');

        if (!empty($generateData['uidSchd'])) {
            $postData = [
                "limited_system" => $generateData['limitedSystem']
            ];
            $jsonPostData = json_encode($postData);
            $response = $webService->request(self::URL_SHKD . self::METHOD_LIST_MESSAGES, $jsonPostData, CurlWebService::METHOD_POST);
            $statusCode = $webService->getStatusCode();

            $data = json_decode($response, true);

            $generateData['startTime'] = $data[0]['start_date'] ? (new DateTime($data[0]['start_date']))->format('d.m.Y H:i:s') : null;
            $generateData['endTime'] = $data[0]['end_date'] ? (new DateTime($data[0]['end_date']))->format('d.m.Y H:i:s') : null;
            $generateData['reason'] = $data[0]['comment'];
            $generateData['endTimeText'] = empty($generateData['endTime']) ? "до уведомления" : $generateData['endTime'];

            $postData = [
                "uid" => $generateData['uidSchd'],
                "limited_system" => $generateData['limitedSystem']
            ];

            $jsonPostData = json_encode($postData);
            $response = $webService->request(self::URL_SHKD . self::METHOD_SHKD_MESSAGECOMPLETED, $jsonPostData, CurlWebService::METHOD_POST);
            $statusCode = $webService->getStatusCode();

            if ($statusCode >= 200 && $statusCode < 300) {
                $messageResponse = "UID = {$generateData['uidSchd']} отключен";
                $data = $this->preparingParameters($generateData, true, $generateData['uidSchd'], $messageResponse);
            } else if ($statusCode == 404) {
                $messageResponse = "UID = {$generateData['uidSchd']} в ШКД не найден";
                $data = $this->preparingParameters($generateData, true, $generateData['uidSchd'], $messageResponse);
            } else {
                $messageResponse = 'Не получилось передать данные, попробуйте позже или обратитесь в ТП (servicedesk@uralsbyt.ru)';
                $data = $this->preparingParameters($generateData, true, $generateData['uidSchd'], $messageResponse);
            }

            $this->addElementIBlock($data);

            $message = self::generateHtmlEmail($generateData);

            $sendEmails = $this->sendEmails($recipients, $generateData['subject'], $message);

            if (!$sendEmails) {
                $this->writeLog("Не удалось отправить email");
                $APPLICATION->RestartBuffer();
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(["success" => false, "message" => "Ошибка отправки уведомления"]);
                CMain::FinalActions();
                die();
            }

            global $APPLICATION;
            $APPLICATION->RestartBuffer();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                "success" => false,
                "status" => 200,
                "message" => $messageResponse
            ]);
            CMain::FinalActions();

            die();
        }

        /*$postData = [
            "applicant" => "Forrest Gump",
            "start_date" => "2025-11-25T18:00:00",
            "end_date" => "2025-11-25T19:30:00",
            "is_further_notice" => true,
            "comment" => "Stop process.",
            "limited_system" => "БЮЛ"
        ];*/
        $postData = [
            "applicant" => $data["APPLICANT"],
            "start_date" => $this->prepareApiDate($generateData['startTime']),
            "end_date" => $this->prepareApiDate($generateData['endTime']),
            "is_further_notice" => $generateData['noLimit'],
            "comment" => $generateData['reason'],
            "limited_system" => $generateData['limitedSystem']
        ];

        $jsonPostData = json_encode($postData);

        $response = $webService->request(self::URL_SHKD . self::METHOD_SHKD_CREATEMESSAGE, $jsonPostData, CurlWebService::METHOD_POST);
        $statusCode = $webService->getStatusCode();

        $decodedResponse = json_decode($response, true);

        if ($statusCode >= 200 && $statusCode < 300) {
            if (json_last_error() === JSON_ERROR_NONE) {

                $message = self::generateHtmlEmail($generateData);

                $uid = $decodedResponse['uid'];
                if ($decodedResponse['isOk']) {
                    $messageResponse = "UID = $uid ";
                } else {
                    $messageResponse = "Конфликт с записью UID = $uid ";
                }
                $data = $this->preparingParameters($generateData, true, $uid, $messageResponse);

                $this->addElementIBlock($data);

                $sendEmails = $this->sendEmails($recipients, $generateData['subject'], $message);

                if (!$sendEmails) {
                    $this->writeLog("Не удалось отправить email");
                    $APPLICATION->RestartBuffer();
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(["success" => false, "message" => "Ошибка отправки уведомления"]);
                    CMain::FinalActions();
                    die();
                }

                global $APPLICATION;
                $APPLICATION->RestartBuffer();
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    "success" => false,
                    "status" => 200,
                    "message" => $messageResponse
                ]);
                CMain::FinalActions();

                die();
            }
        } else {
            $responseShkd = false;
            $message = 'Код ошибки: ' . $statusCode;
            $data = $this->preparingParameters($generateData, $responseShkd, $statusCode, $message);
            $this->addElementIBlock($data);

            http_response_code($statusCode); // ошибка от внешнего сервиса
            $APPLICATION->RestartBuffer();
            echo json_encode(["status" => $statusCode, "message" => $decodedResponse['message']]);
            CMain::FinalActions();
            die();
        }
    }

    /**
     * Вспомогательная функция для получения ID варианта списка (VALUE_ENUM_ID) по его XML_ID.
     *
     * @param int $iblockId ID инфоблока.
     * @param string $propertyCode Символьный код свойства типа "Список".
     * @param string $enumXmlId XML_ID нужного варианта списка.
     * @return int|null Возвращает VALUE_ENUM_ID или null, если не найден.
     */
    public function getEnumIdByXmlId($iblockId, $propertyCode, $enumXmlId)
    {
        // Сначала получаем ID самого свойства
        $resProp = CIBlockProperty::GetList(
            array(),
            array("IBLOCK_ID" => $iblockId, "CODE" => $propertyCode, "ACTIVE" => "Y")
        );
        if ($arProp = $resProp->Fetch()) {
            $propertyId = $arProp["ID"];

            // Затем получаем ID варианта списка по его XML_ID
            $resEnum = CIBlockPropertyEnum::GetList(
                array(),
                array("PROPERTY_ID" => $propertyId, "XML_ID" => $enumXmlId)
            );
            if ($arEnum = $resEnum->Fetch()) {
                return $arEnum["ID"];
            } else {
                return null;
            }
        } else {
            return null;
        }
    }

    private function addElementIBlock($data)
    {
        if (!CModule::IncludeModule("iblock")) {
            die("Модуль инфоблоков не установлен.");
        }

        $el = new CIBlockElement;

        $arFields = array(
            "IBLOCK_ID" => $this->iblockId,
            "NAME" => "-",
            "ACTIVE" => "Y",
            "DETAIL_TEXT_TYPE" => "text",
            "SORT" => 500,
            "PROPERTY_VALUES" => array(
                "DO_UVEDOMLENIYA" => $data["doUvedomleniya"],
                "TIP_UVEDOMLENIYA" => $data["tipUvedomleniya"],
                "OGRANICHIVAEMAYA_SISTEMA" => $data["ogranichivaemayaSistema"],
                "DATA_SOZDANIYA" => $data["dateCreate"],
                "VREMYA_OKONCHANIYA" => $data["endTime"],
                "VREMYA_NACHALA" => $data["startTime"],
                "ZAYAVITEL" => $data["userId"],
                "STATUS_SHKD" => $data["statusShkd"],
                "GUID_SHKD" => $data["uidShkd"],
                "PRICHINA" => $data["reason"],
                "DETALNOE_OPISANIE" => $data["detailText"],
            )
        );

        if ($newElementId = $el->Add($arFields)) {
            $this->writeLog("Элемент инфоблока создан: ID $newElementId");

        } else {
            $errorMessage = $el->LAST_ERROR; // Получаем текст ошибки от CIBlockElement
            $this->writeLog("Ошибка создания элемента инфоблока: " . $errorMessage);
        }
    }

    private function sendEmails($recipients, $subject, $message)
    {
        $sendResult = Event::send([
            "EVENT_NAME" => self::EMAIL_EVENT_NAME,
            "LID" => 's1',
            "C_FIELDS" => [
                "EMAIL_TO" => $recipients,
                "SUBJECT" => $subject,
                "BODY" => $message
            ],
        ]);

        if ($sendResult->isSuccess()) {
            $this->writeLog("Email sending process completed.");
            return true;
        }
        return false;
    }

    private function preparingParameters($data, $statusShkd, $uid, $message): array
    {
        $doUvedomleniyaXmlId = ($data['noLimit'] === "on") ? "do_uvedomleniya_yes" : "do_uvedomleniya_not";
        $statusShkdXmlId = ($statusShkd === true) ? "status_shkd_success" : "status_shkd_fail";
        $ogranichivaemayaSistemaXmlId = 'ogranichivaemaya_sistema_bul';

        $doUvedomleniya = $this->getEnumIdByXmlId($this->iblockId, $this->doUvedomleniya, $doUvedomleniyaXmlId);

        $tipUvedomleniyaEnumId = $this->getEnumIdByXmlId($this->iblockId, $this->tipUvedomleniya, $data['tipUvedomleniya']);
        $ogranichivaemayaSistemaEnumId = $this->getEnumIdByXmlId($this->iblockId, $this->ogranichivaemayaSistema, $ogranichivaemayaSistemaXmlId);
        $statusShkdEnumId = $this->getEnumIdByXmlId($this->iblockId, $this->statusShkd, $statusShkdXmlId);

        $endTimeFormat = (empty($data['endTime'])) ? "" : (new DateTime($data['endTime']))->format('Y-m-d H:i:s');
        $startTimeFormat = (empty($data['startTime'])) ? "" : (new DateTime($data['startTime']))->format('Y-m-d H:i:s');
        $data = [
            "reason" => $data['reason'],
            "dateCreate" => $data['dateCreate'],
            "startTime" => $startTimeFormat,
            "endTime" => $endTimeFormat,
            "userId" => $data['userId'],
            "tipUvedomleniya" => $tipUvedomleniyaEnumId,
            "doUvedomleniya" => $doUvedomleniya,
            "ogranichivaemayaSistema" => $ogranichivaemayaSistemaEnumId,
            "statusShkd" => $statusShkdEnumId,
            "uidShkd" => $uid,
            "detailText" => $message
        ];

        return $data;
    }

    /**
     * Подготовка даты для API: формат YYYY-MM-DDTHH:MM:SS
     * Если дата пустая — возвращает null (поле будет удалено из запроса)
     */
    private function prepareApiDate(?string $date): ?string
    {
        if (empty($date)) {
            return null; // Поле будет исключено из запроса
        }

        // Если уже есть секунды — возвращаем как есть
        if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}$/', $date)) {
            return $date;
        }

        // Если нет секунд — добавляем :00
        if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $date)) {
            return $date . ':00';
        }

        // Попытка распарсить через strtotime (для других форматов)
        $timestamp = strtotime($date);
        return $timestamp ? date('Y-m-d\TH:i:s', $timestamp) : null;
    }

    private function generateHtmlEmail($data)
    {
        $notifyType = htmlspecialchars($data['notifyType']);
        $startTime = htmlspecialchars($data['startTime']);
        $endTimeText = htmlspecialchars($data['endTimeText']);
        $dateCreate = htmlspecialchars($data['dateCreate']);
        $reason = htmlspecialchars($data['reason']);
        $userName = htmlspecialchars($data['userName']);

        $primaryColor = '#4fac6f';
        $accentColor = '#fbba00';
        $bgColor = '#f5f7fa';
        $textColor = '#333333';

        return <<<HTML
            <!DOCTYPE html>
            <html lang="ru" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
            <head>
                <meta charset="utf-8">
                <meta name="viewport" content="width=device-width">
                <meta http-equiv="X-UA-Compatible" content="IE=edge">
                <title></title>
                <!--[if mso]>
                <style>
                    * { font-family: Arial, sans-serif !important; }
                </style>
                <![endif]-->
            </head>
            <body width="100%" style="margin:0; padding:0; background-color:{$bgColor}; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color:{$textColor};">
                <center style="width:100%; table-layout:fixed; background-color:{$bgColor}; padding:20px 0;">
                    <table width="600" cellpadding="0" cellspacing="0" border="0" style="background:#ffffff; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.1); margin:0 auto; max-width:600px; width:100%;">
                        <!-- Header -->
                        <tr>
                            <td style="background:{$primaryColor}; padding:24px; text-align:center; border-radius:8px 8px 0 0;">
                                <h1 style="margin:0; color:#ffffff; font-size:20px; font-weight:600;">🔔 Уведомление БЮЛ</h1>
                            </td>
                        </tr>
                        
                        <!-- Content -->
                        <tr>
                            <td style="padding:24px;">
                                <p style="margin:0 0 16px; font-size:16px; line-height:1.5;">Добрый день!</p>
                                
                                <!-- Main info block -->
                                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:{$bgColor}; border-left:4px solid {$accentColor}; border-radius:4px; margin:0 0 20px;">
                                    <tr>
                                        <td style="padding:16px;">
                                            <p style="margin:0 0 8px; font-size:15px;">
                                                <strong>Работа в БЮЛ:</strong><br>
                                                <span style="color:{$accentColor}; font-weight:600;">{$notifyType}</span>
                                            </p>
                                            <p style="margin:0 0 8px; font-size:15px;">
                                                <strong>Время:</strong><br>
                                                {$startTime} — {$endTimeText}
                                            </p>
                                            <p style="margin:0; font-size:15px;">
                                                <strong>Дата создания заявки:</strong><br>
                                                {$dateCreate}
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                                
                                <!-- Reason block -->
                                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px;">
                                    <tr>
                                        <td style="padding:12px 16px; background:#fff8e6; border:1px solid #ffd54f; border-radius:4px;">
                                            <p style="margin:0; font-size:14px;">
                                                <strong>⚠️ Причина:</strong><br>
                                                <span style="color:#5d4037;">{$reason}</span>
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                                
                                <!-- Footer info -->
                                <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                    <tr>
                                        <td style="padding:12px 0; border-top:1px solid #e0e0e0;">
                                            <p style="margin:0; font-size:14px; color:#666;">
                                                <strong>Заявитель:</strong> {$userName}
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                        
                        <!-- Footer -->
                        <tr>
                            <td style="padding:16px 24px; background:#f8f9fa; text-align:center; font-size:12px; color:#888; border-radius:0 0 8px 8px;">
                                <p style="margin:0;">Это автоматическое уведомление, просьба не отвечать на него</p>
                            </td>
                        </tr>
                    </table>
                </center>
            </body>
            </html>
            HTML;
    }

    /**
     * Записывает сообщение в лог-файл.
     * Файл создается автоматически с именем log_ГГГГ-ММ-ДД.log
     *
     * @param string $message Сообщение для записи.
     */
    protected function writeLog($message)
    {
        if (!is_dir($_SERVER["DOCUMENT_ROOT"] . self::LOG_DIR)) {
            mkdir($_SERVER["DOCUMENT_ROOT"] . self::LOG_DIR, 0755, true);
        }

        $fileName = "log_" . date("Y-m-d") . ".log";
        $filePath = self::LOG_DIR . $fileName;
        $logMessage = "[" . date("Y-m-d H:i:s") . "] " . $message . PHP_EOL;

        file_put_contents($filePath, $logMessage, FILE_APPEND | LOCK_EX);
    }
}