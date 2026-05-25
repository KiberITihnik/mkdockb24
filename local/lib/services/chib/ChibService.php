<?php

namespace Local\Services\Chib;

use Bitrix\Main\Loader;
use Bitrix\Crm\ItemIdentifier;
use Bitrix\Crm\Service\Container;
use Bitrix\Crm\CompanyTable;
use Bitrix\Crm\ContactTable;
use Bitrix\Main\Mail\Event;
use Bitrix\Tasks\Item\Task;
use Bitrix\Main\Type\DateTime;
use Bitrix\Crm\FieldMultiTable;
use Bitrix\Tasks\Util\Collection;
use CCrmCompany;
use CCrmContact;
use CCrmOwnerType;
use CCrmFieldMulti;

use CCrmSecurityHelper;
use Exception;
use InvalidArgumentException;
use Local\Integrations\Chib\ChibIntegration;
use Throwable;

/**
 * Class ChibService - сервис для обработки запросов и взаимодействия с внешним API.
 */
class ChibService
{
    private $valueLS;
    private $objectId;
    private $postData;
    const TYPE_OBJECT = 4;
    const TYPE_CONTACT = 3;
    const TYPE_DEAL = 2;
    const TYPE_TASK = 5;
    const PHONE = 'PHONE';
    const EMAIL = 'EMAIL';
    const UF_CRM_1614584657198 = 124;
    const UF_CRM_1614705167584 = 121;
    const COMPANY_FIELD_CODE_YSLUGI = '121'; //ТЭ ФЛ
    const CONTACT_FIELD_ID_CN = 'UF_CRM_CONTACT_ID_CN_CHIB';
    const UF_CRM_CONTACT_CHIB_HISTORY = 'UF_CRM_CONTACT_CHIB_HISTORY';

    public function __construct(array $postData = null)
    {
        // Сохраняем данные, если они были переданы, но НЕ обрабатываем их сразу
        if ($postData !== null) {
            $this->postData = $postData;
        }
    }

    /**
     * Создает новые компании в CRM на основе данных из ЧИБ ЦН по ЛС.
     *
     * @param array $data Массив данных для создания компании.
     * @return array Массив с результатами: ['created' => [], 'errors' => []]
     */
    public static function addObjectLsProcess($data): array
    {
        if (!Loader::includeModule('crm')) {
            return [
                'created' => [],
                'found' => [],
                'errors' => ['CRM module not loaded']
            ];
        }

        $result = [
            'created' => [],
            'found' => [],
            'errors' => []
        ];

        try {
            // 1. Подготовка полей компании (включая TITLE)
            $companyFields = self::prepareCompanyFields($data);
            //var_dump($companyFields);

            if (empty($companyFields['TITLE'])) {
                throw new InvalidArgumentException('Company TITLE is required');
            }

            // 2. Поиск существующей компании по точному совпадению TITLE
            $existingCompany = self::findCompanyByTitle($companyFields['TITLE']);

            if ($existingCompany) {
                $result['found'][] = [
                    'id' => (int)$existingCompany['ID'],
                    'title' => $existingCompany['TITLE'],
                ];

                return $result;
            }

            // 3. Компании нет — создаём новую
            $companyId = self::addCCrmCompany($companyFields);
            var_dump($companyId);

            if ($companyId && (int)$companyId > 0) {
                $result['created'][] = [
                    'id' => (int)$companyId['id'],
                    'title' => $companyFields['TITLE'],
                ];
            }

        } catch (Exception $e) {
            $result['errors'][] = [
                'external_id' => $data['accountNumber'] ?? null,
                'exception' => $e->getMessage(),
                'trace' => getenv('BITRIX_DEBUG') ? $e->getTraceAsString() : null
            ];
        }
        return $result;
    }

    /**
     * Подготавливает поля компании для создания из внешних данных.
     *
     * @param array $el Данные из внешней системы.
     * @return array Массив полей для \Bitrix\Crm\Company.
     */
    protected static function prepareCompanyFields(array $el): array
    {
        $fields = [];

        // Обязательные поля
        if (!empty($el['accountNumber'])) {
            $fields['TITLE'] = trim($el['accountNumber']); // Название ЛС
        }

        // Дополнительные поля
        $fieldMap = [
            'ADDRESS' => $el['address'] ?? null,
            'UF_CRM_1614588230010' => $el['abonent']['client']['name'] ?? null,
            'UF_CRM_1614584657198' => self::UF_CRM_1614584657198, // Статичное значение, всегда добавляем
            'UF_CRM_1614705167584' => self::UF_CRM_1614705167584, // Статичное значение, всегда добавляем
            'UF_CRM_1614705655323' => $el['lodgerCount'] ?? null,
            'UF_CRM_1614705876361' => $el['els'] ?? null,
            'UF_CRM_1614705671083' => $el['totalSquare'] ?? null,
            'UF_CRM_1614705858564' => $el['companyName'] ?? null,
            //'UF_CRM_1614705839397' => $el['houseType'] ?? null,
            'UF_ID_CLIENT_CHIB' => $el['abonent']['client']['id'] ?? null, //Комментарий по лс/ID клиента ЧИБ
            'UF_CRM_1614707321464' => $el['abonent']['inn'] ?? null,
            'UF_CRM_1613818666735' => $el['accountNumber'] ?? null,
            'UF_CRM_1613911308229' =>  "ЧО",
        ];

        foreach ($fieldMap as $fieldCode => $value) {
            // Пропускаем пустые значения, но оставляем "0" и ложные строки, если это валидные данные
            if ($value !== null && $value !== '' && $value !== []) {
                $fields[$fieldCode] = is_string($value) ? trim($value) : $value;
            }
        }

        return $fields;
    }

    /**
     * Создание компании в CRM с обработкой ошибок и логированием
     *
     * @param array $entityFields Поля компании для создания
     * @return array ['success' => bool, 'id' => int|null, 'error' => string|null]
     */
    public static function addCCrmCompany(array $entityFields): array
    {
        $result = [
            'success' => false,
            'id' => null,
            'error' => null
        ];

        // 1. Валидация входных данных
        if (empty($entityFields)) {
            $errorMsg = 'Empty entity fields';
            echo "[ERROR] $errorMsg\n";

            $result['error'] = $errorMsg;
            return $result;
        }

        if (empty($entityFields['TITLE'])) {
            $errorMsg = 'Company TITLE is required';
            echo "[ERROR] $errorMsg\n";

            $result['error'] = $errorMsg;
            return $result;
        }

        // 2. Проверка загрузки модуля CRM
        if (!Loader::includeModule('crm')) {
            $errorMsg = 'CRM module not loaded';
            echo "[ERROR] $errorMsg\n";

            $result['error'] = $errorMsg;
            return $result;
        }

        // 3. Создание компании
        try {
            $entityObject = new CCrmCompany(false);

            $entityId = $entityObject->Add(
                $entityFields,
                true, // $bUpdateSearch
                [
                    'CURRENT_USER' => 1,
                    'DISABLE_SONET_LOG' => true, // Опционально: не создавать события в ленте
                ]
            );

            // 4. Проверка результата
            if ($entityId && (int)$entityId > 0) {
                $result['success'] = true;
                $result['id'] = (int)$entityId;

                $message = "Company CREATED: ID={$entityId}, TITLE={$entityFields['TITLE']}";
                echo "[OK] $message\n";

            } else {
                // Ошибка создания (получаем LAST_ERROR)
                $error = $entityObject->LAST_ERROR ?? 'Unknown error';

                $result['error'] = $error;

                $message = "Company CREATE FAILED: TITLE={$entityFields['TITLE']}, ERROR={$error}";
                echo "[ERROR] $message\n";

                // Детальный вывод полей для отладки
                if (defined('BITRIX_DEBUG') && BITRIX_DEBUG) {
                    echo "[DEBUG] Fields:\n";
                    print_r($entityFields);
                }
            }

        } catch (Throwable $e) {
            // 5. Обработка исключений
            $error = $e->getMessage();
            $trace = getenv('BITRIX_DEBUG') ? $e->getTraceAsString() : '';

            $result['error'] = $error;

            $message = "Company CREATE EXCEPTION: TITLE={$entityFields['TITLE']}, ERROR={$error}";

            echo "[EXCEPTION] $message\n";

            if ($trace) {
                echo "[TRACE] $trace\n";
            }
        }

        return $result;
    }

    private static function findCompanyByTitle($title)
    {
        if (!Loader::includeModule('crm')) {
            return "ERROR: CRM module not loaded\n";
        }

        $dbRes = CompanyTable::getList([
            'filter' => [
                '=TITLE' => $title,
            ],
            'select' => ['ID', 'TITLE'],
            'order' => ['ID' => 'DESC'],
            'limit' => 1
        ]);

        $company = $dbRes->fetch();

        if ($company) {
            return $company;
        } else {
            return [];
        }
    }

    /**
     * Обрабатывает входящий POST-запрос.
     *
     * @param array $postData
     */
    public static function processRequest($postData)
    {
        if (!is_dir($_SERVER["DOCUMENT_ROOT"] . '/local/log/services/chib/')) {
            mkdir($_SERVER["DOCUMENT_ROOT"] . '/local/log/services/chib/', 0755, true); // Ensure recursive directory creation
        }
        $currentDateTime = new DateTime();
        file_put_contents($_SERVER["DOCUMENT_ROOT"] . '/local/log/services/chib/chibService.log', '------TASK-START-----processRequest' . $currentDateTime->format("d.m.Y H:i:s") . '-----' . PHP_EOL, FILE_APPEND);

        // Проверка наличия ключей
        $entityId = isset($postData["entityId"]) ? $postData["entityId"] : null;
        $typeId = isset($postData["typeId"]) ? $postData["typeId"] : null;

        if (!Loader::includeModule('crm') || !Loader::includeModule('tasks')) return [];

        /**
         * Обрабатывает объект/ контакты и сделки/ задачу.
         *
         * @param int $typeId Тип объекта.
         * @param int $entityId Идентификатор объекта.
         */
        if ($typeId == self::TYPE_OBJECT) {
            $resultValueLS = self::processObject($entityId);
        } elseif ($typeId == self::TYPE_DEAL) {
            $resultValueLS = self::processDeals($typeId, $entityId);
            return $resultValueLS;
        } elseif ($typeId == self::TYPE_TASK) {
            self::processTask($entityId);
        }

        return [];
    }

    private static function processObject($entityId)
    {
        $objectId = $entityId;
        $companyFields = self::fetchCompanyFields($objectId);

        if ($companyFields) {
            if ($companyFields['UF_CRM_1614705167584'] == self::COMPANY_FIELD_CODE_YSLUGI) {
                $valueLS = $companyFields['UF_CRM_1613818666735'];
                $response = ChibIntegration::postContactCurlChib($valueLS, $objectId);
                $fioClient = ChibIntegration::postInfoCurlChib($valueLS, $objectId);
                self::postCurlJson($response, $objectId, $fioClient);
                return $valueLS;
            } else {
                die('Условие не выполняется. Выполнение кода прервано.');
            }
        } else {
            die('Условие не выполняется. Выполнение кода прервано.');
        }
    }

    private static function processDeals($typeId, $entityId)
    {
        $child = new ItemIdentifier(CCrmOwnerType::Deal, $entityId);
        $parents = Container::getInstance()->getRelationManager()->getParentElements($child);

        $filteredArray = array_filter(
            $parents,
            function ($parent) {
                return $parent->getEntityTypeId() === self::TYPE_OBJECT;
            }
        );

        $filteredCompanyIds = array_map(
            function ($parent) {
                return $parent->getEntityId();
            },
            $filteredArray
        );

        //получения первого и единственного элемента массива, независимо от индекса
        $objectId = !empty($filteredCompanyIds) ? reset($filteredCompanyIds) : null;
        $companyFields = self::fetchCompanyFields($objectId);

        if ($companyFields) {
            if ($companyFields['UF_CRM_1614705167584'] === self::COMPANY_FIELD_CODE_YSLUGI) {
                $valueLS = $companyFields['UF_CRM_1613818666735'];
            } else {
                die('Условие не выполняется. Выполнение кода прервано.');
            }
        }
        $response = ChibIntegration::postContactCurlChib($valueLS, $objectId);
        $fioClient = ChibIntegration::postInfoCurlChib($valueLS, $objectId);
        self::postCurlJson($response, $objectId, $fioClient);

        return $valueLS;

    }

    private static function processTask($entityId)
    {
        $task = Task::getInstance($entityId);
        if (!$task->getId()) {
            return false;
        }

        $taskData = $task->getData();

        if (!isset($taskData['UF_CRM_TASK']) || !($taskData['UF_CRM_TASK'] instanceof Collection)) {
            return false;
        }

        $ufCrmTaskValue = $taskData['UF_CRM_TASK']->toArray()[0] ?? null;

        if ($ufCrmTaskValue === null || strpos($ufCrmTaskValue, 'D_') !== 0) {
            return false;
        }

        $entityDealId = (int)substr($ufCrmTaskValue, 2);

        $child = new ItemIdentifier(CCrmOwnerType::Deal, $entityDealId);
        $parents = Container::getInstance()->getRelationManager()->getParentElements($child);

        $filteredArray4 = array_filter(
            $parents,
            function ($parent) {
                return $parent->getEntityTypeId() === self::TYPE_OBJECT;
            }
        );

        $filteredCompanyIds = array_map(
            function ($parent) {
                return $parent->getEntityId();
            },
            $filteredArray4
        );

        //получения первого и единственного элемента массива, независимо от индекса
        $objectId = !empty($filteredCompanyIds) ? reset($filteredCompanyIds) : null;
        $companyFields = self::fetchCompanyFields($objectId);

        if ($companyFields && $companyFields['UF_CRM_1614705167584'] === self::COMPANY_FIELD_CODE_YSLUGI) {
            $valueLS = $companyFields['UF_CRM_1613818666735'];
        } else {
            die('Условие не выполняется. Выполнение кода прервано.');
        }
        $response = ChibIntegration::postContactCurlChib($valueLS, $objectId);
        $fioClient = ChibIntegration::postInfoCurlChib($valueLS, $objectId);
        self::postCurlJson($response, $objectId, $fioClient);
        return '';
    }

    public static function postCurlJson($response, $objectId, $fioClient)
    {
        $data = json_decode($response, true);

        if ($data === null) {
            return;
        }
        $phones = [];
        $emails = [];

        foreach ($data as $item) {
            switch ($item['sort']) {
                case 'ТЕЛЕФОН':
                    $phones[] = $item['value'];
                    break;
                case 'ЭЛ. ПОЧТА':
                    $emails[] = $item['value'];
                    break;
                default:
                    break;
            }
        }

        // Получаем первый элемент массива и извлекаем значение id
        if (isset($data[0]['client']['id'])) {
            $idCn = $data[0]['client']['id'];
        }

        if (empty($phones) && empty($emails)) {
            self::processContactsWithoutAddress($objectId);
        } else {
            self::postEmailOrPhoneByObject($emails, $phones, $objectId, $idCn, $fioClient);
        }

        die();
    }

    private static function postEmailOrPhoneByObject($emails, $phones, $objectId, $idCn, $fioClient)
    {
        if (!Loader::includeModule('crm')) {
            die('Модуль CRM не установлен');
        }

        $cleanedPhones = self::cleanedPhones($phones);

        $child = new ItemIdentifier(CCrmOwnerType::Company, $objectId);
        $childs = Container::getInstance()->getRelationManager()->getChildElements($child);

        $contactsIds = [];
        foreach ($childs as $child) {
            if ($child->getEntityTypeId() === self::TYPE_CONTACT) {
                $contactsIds[] = $child->getEntityId();
            }
        }

        $foundContactIds = array_merge(
            self::findContactIdsByField($cleanedPhones, CCrmFieldMulti::PHONE, $contactsIds),
            self::findContactIdsByField($emails, CCrmFieldMulti::EMAIL, $contactsIds)
        );

        $foundContactIds = array_unique($foundContactIds);

        if (!empty($foundContactIds)) {
            self::updateContact($emails, $phones, $idCn, $foundContactIds);
        }/* else {
            self::createContactIfNotExists($emails, $cleanedPhones, $objectId, $idCn, $fioClient);
        }*/
    }

    private static function processContactsWithoutAddress($objectId)
    {
        if (!$objectId) {
            return;
        }

        $child = new ItemIdentifier(CCrmOwnerType::Company, $objectId);
        $childs = Container::getInstance()->getRelationManager()->getChildElements($child);

        $contactsIds = [];
        foreach ($childs as $child) {
            if ($child->getEntityTypeId() === self::TYPE_CONTACT) {
                $contactsIds[] = $child->getEntityId();
            }
        }

        $contactList = ContactTable::getList(array(
            'filter' => array(
                'ID' => $contactsIds,
            ),
            'select' => array('ID', self::CONTACT_FIELD_ID_CN)
        ))->fetchAll();

        foreach ($contactList as $contact) {
            $contactId = $contact['ID'];
            $fieldValue = $contact[self::CONTACT_FIELD_ID_CN];

            if (!empty($fieldValue)) {
                self::updateContactFields($contactId);
            }
        }
    }

    private static function updateContactFields($contactId)
    {
        self::deleteFieldMultiByType($contactId, CCrmFieldMulti::EMAIL);
        self::deleteFieldMultiByType($contactId, CCrmFieldMulti::PHONE);
    }

    private static function updateContact($emails, $phones, $idCn, $foundContactIds)
    {
        if (!$idCn) {
            return;
        }
        file_put_contents($_SERVER["DOCUMENT_ROOT"] . '/local/log/services/chib/updateContact.log', 'updateContact ' . PHP_EOL, FILE_APPEND);

        Loader::includeModule('crm');

        foreach ($foundContactIds as $contactId) {
            $contact = ContactTable::getList([
                'select' => ['ID', 'FULL_NAME', self::CONTACT_FIELD_ID_CN],
                'filter' => ['=ID' => $contactId],
            ])->fetch();

            if (empty($contact[self::CONTACT_FIELD_ID_CN])) {
                $updateResult = ContactTable::update(
                    $contactId,
                    [
                        self::CONTACT_FIELD_ID_CN => $idCn,
                        self::UF_CRM_CONTACT_CHIB_HISTORY => 'поле ID ЦН обновлено ' . date('Y-m-d H:i:s'),
                    ]
                );
                self::handleUpdateResult($updateResult, $contactId);
            }
        }
    }

    private static function handleUpdateResult($updateResult, $contactId)
    {
        if ($updateResult->isSuccess()) {
            file_put_contents($_SERVER["DOCUMENT_ROOT"] . '/local/log/services/chib/chibService.log', 'Successfully updated custom field ID из Центра начислений for contact ' . $contactId . PHP_EOL, FILE_APPEND);
        } else {
            $errors = $updateResult->getErrorMessages();
            file_put_contents($_SERVER["DOCUMENT_ROOT"] . '/local/log/services/chib/chibService.log', 'Error updating custom field ID из Центра начислений:  ' . implode(', ', $errors) . PHP_EOL, FILE_APPEND);
        }
        file_put_contents($_SERVER["DOCUMENT_ROOT"] . '/local/log/services/chib/chibService.log', 'Memory usage true: ' . round(memory_get_usage(true) / 1024 / 1024, 0) . ' MB' . PHP_EOL, FILE_APPEND);
    }

    private static function createContactIfNotExists($emails, $phones, $objectId, $idCn, $fioClient)
    {
        $formatFio = self::formatFIO($fioClient);
        $bCheckRight = true;

        $contactFields = [
            'LAST_NAME' => $formatFio['LAST_NAME'],
            'NAME' => $formatFio['NAME'],
            'SECOND_NAME' => $formatFio['SECOND_NAME'],
            "FM" => [
                "PHONE" => [],
                "EMAIL" => []
            ],
            self::CONTACT_FIELD_ID_CN => $idCn,
            self::UF_CRM_CONTACT_CHIB_HISTORY => 'Создан контакт от ЧИБ ' . date('Y-m-d H:i:s'),
            'COMPANY_IDS' => [$objectId],
            "OPENED" => "Y", // "Доступен для всех" = Да
        ];

        foreach ($phones as $index => $phone) {
            $contactFields["FM"]["PHONE"]["n" . $index] = [
                "VALUE" => $phone,
                "VALUE_TYPE" => "WORK"
            ];
        }

        foreach ($emails as $index => $email) {
            $contactFields["FM"]["EMAIL"]["n" . $index] = [
                "VALUE" => $email,
                "VALUE_TYPE" => "WORK"
            ];
        }

        $contactEntity = new CCrmContact($bCheckRight);
        $contactId = $contactEntity->Add(
            $contactFields,
            $bUpdateSearch = true,
            $arOptions = [
                'CURRENT_USER' => CCrmSecurityHelper::GetCurrentUserID(),
            ]
        );
    }

    private static function findContactIdsByField($values, $typeId, $contactsIds)
    {
        $foundIds = [];
        foreach ($values as $value) {
            $resFieldMulti = FieldMultiTable::getList([
                'filter' => [
                    '=ENTITY_ID' => CCrmOwnerType::ContactName,
                    '=TYPE_ID' => $typeId,
                    '=VALUE' => $value,
                    '@ELEMENT_ID' => $contactsIds
                ]
            ]);

            while ($multifield = $resFieldMulti->fetch()) {
                $foundIds[] = $multifield['ELEMENT_ID'];
            }
        }
        return $foundIds;
    }

    private static function deleteFieldMultiByType($contactId, $typeId)
    {
        $resFields = FieldMultiTable::getList([
            'filter' => [
                '=ENTITY_ID' => CCrmOwnerType::ContactName,
                '=ELEMENT_ID' => $contactId,
                '=TYPE_ID' => $typeId,
            ]
        ]);

        while ($field = $resFields->fetch()) {
            $fieldId = $field['ID'];
            FieldMultiTable::delete($fieldId);
        }
    }

    private static function cleanedPhones($phones)
    {
        $cleanedPhones = [];
        foreach ($phones as $phone) {
            $cleanedPhone = preg_replace('/[^0-9]/', '', $phone);

            if (strlen($cleanedPhone) === 10) {
                $cleanedPhone = '+7' . $cleanedPhone;
            } elseif (strpos($phone, '+') === 0) {
                $cleanedPhone = '+' . $cleanedPhone;
            }
            $cleanedPhones[] = $cleanedPhone;
            unset($cleanedPhone);
        }
        return $cleanedPhones;
    }

    private static function fetchCompanyFields($objectId)
    {
        return CompanyTable::getList([
            'select' => ['ID', 'UF_CRM_1614705167584', 'UF_CRM_1613818666735'],
            'filter' => ['=ID' => $objectId],
            'order' => ['DATE_CREATE' => 'ASC'],
            'limit' => 1,
        ])->fetch();
    }

    private static function formatFIO($fioClient)
    {
        $fioParts = explode(' ', $fioClient);

        if (count($fioParts) === 3) {
            // Форматируем каждую часть
            $lastName = mb_convert_case(mb_strtolower($fioParts[0]), MB_CASE_TITLE, "UTF-8");
            $name = mb_convert_case(mb_strtolower($fioParts[1]), MB_CASE_TITLE, "UTF-8");
            $secondName = mb_convert_case(mb_strtolower($fioParts[2]), MB_CASE_TITLE, "UTF-8");

            return [
                'LAST_NAME' => $lastName,
                'NAME' => $name,
                'SECOND_NAME' => $secondName
            ];
        }

        return [];
    }

    /**
     * Отправка email-уведомления о результатах обработки ЧИБ ЛС
     *
     * @param array $summary Массив с результатами (created, found, errors)
     * @param array $recipients Массив email-адресов получателей
     * @return bool
     */
    public static function sendProcessingNotification(array $summary, string $csvFile, array $recipients = []): bool
    {
        // Если нет поводов для уведомления — не отправляем
        if (empty($summary['found']) && empty($summary['errors'])) {
            return false;
        }

        $subject = sprintf(
            'ЧИБ ЛС: ✅%d 🔍%d ❌%d | %s',
            count($summary['created'] ?? []),
            count($summary['found'] ?? []),
            count($summary['errors'] ?? []),
            date('d.m.Y')
        );

        $messageHtml = self::generateNotificationHtml($summary);

         Event::send([
            'EVENT_NAME' => 'CHIB_LS_NOTIFY',
            'LID' => 's1',
            'C_FIELDS' => [
                'EMAIL_TO' => $recipients,
                'SUBJECT' => $subject,
                'BODY' => $messageHtml,
                'CREATED_COUNT' => count($summary['created'] ?? []),
                'FOUND_COUNT' => count($summary['found'] ?? []),
                'ERROR_COUNT' => count($summary['errors'] ?? []),
                'DURATION' => round($summary['duration'] ?? 0, 2),
            ],
             "FILE" => [
                 $csvFile,
             ]
        ]);

        return true;
    }

    /**
     * Отправка уведомления ТОЛЬКО при ошибках (код события: CHIB_LS_ERROR_NOTIFY)
     */
    public static function sendErrorNotification(array $summaryResult, string $csvFile = null, array $recipients = [])
    {
        if (empty($recipients)) {
            $recipients = ['Artem.Lozovskiy@uralsbyt.ru'];
        }

        $subject = sprintf(
            '🚨 [CHIB_LS_ERROR_NOTIFY] Критические ошибки ЧИБ ЛС: %d | %s',
            count($summaryResult['errors'] ?? []),
            date('d.m.Y H:i:s')
        );

        $messageHtml = '<h2>⚠️ Критические ошибки обработки ЧИБ ЛС</h2>';
        $messageHtml .= '<p><b>Дата:</b> ' . date('d.m.Y H:i:s') . '</p>';
        $messageHtml .= '<p><b>Всего обработано:</b> ' . ($summaryResult['processed'] ?? 0) . '</p>';
        $messageHtml .= '<p><b>Ошибок:</b> ' . count($summaryResult['errors'] ?? []) . '</p>';

        if (!empty($summaryResult['errors'])) {
            $messageHtml .= '<h3>Детали ошибок:</h3><ul style="font-family: monospace;">';
            foreach ($summaryResult['errors'] as $err) {
                $acc = htmlspecialchars($err['accountNumber'] ?? $err['id'] ?? 'N/A');
                $msg = htmlspecialchars($err['error'] ?? 'Unknown error');
                $step = htmlspecialchars($err['step'] ?? 'unknown');
                $trace = isset($err['trace']) ? '<br><small>Trace: ' . htmlspecialchars(substr($err['trace'], 0, 200)) . '...</small>' : '';
                $messageHtml .= "<li><b>[$step]</b> $acc: $msg$trace</li>";
            }
            $messageHtml .= '</ul>';
        }

        $mailFields = [
            'EMAIL_TO' => implode(',', $recipients),
            'SUBJECT' => $subject,
            'MESSAGE' => $messageHtml,
            'ERROR_COUNT' => count($summaryResult['errors'] ?? []),
            'PROCESSED_COUNT' => $summaryResult['processed'] ?? 0,
            'DURATION' => round($summaryResult['duration'] ?? 0, 2),
        ];

        // Вложение файла, если он есть
        $eventParams = [
            'EVENT_NAME' => 'CHIB_LS_ERROR_NOTIFY',
            'LID' => 's1',
            'C_FIELDS' => $mailFields,
        ];

        if ($csvFile && file_exists($csvFile)) {
            $eventParams["FILE"] = [$csvFile];
        }

        $result = \Bitrix\Main\Mail\Event::send($eventParams);
        return $result;
    }
    /**
     * Генерация HTML-контента для email-уведомления
     */
    protected static function generateNotificationHtml(array $summary): string
    {
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>
        body { font-family: Arial, sans-serif; font-size: 14px; color: #333; }
        .header { background: #2fc6f6; color: #fff; padding: 15px; border-radius: 4px 4px 0 0; }
        .stats { background: #f5f5f5; padding: 10px 15px; border-bottom: 1px solid #ddd; }
        .stats span { margin-right: 20px; font-weight: bold; }
        .stats .ok { color: #28a745; }
        .stats .warn { color: #ffc107; }
        .stats .err { color: #dc3545; }
        .section { margin: 15px; }
        .section h4 { margin: 0 0 10px; padding-bottom: 5px; border-bottom: 2px solid #eee; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 8px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f9f9f9; }
        .footer { font-size: 12px; color: #777; margin: 20px 15px; padding-top: 10px; border-top: 1px solid #eee; }
    </style></head><body>';

        // Заголовок
        $html .= '<div class="header"><h3>📊 Отчёт по обработке ЛС (ЧИБ)</h3></div>';

        // Статистика
        $html .= '<div class="stats">
            <span class="ok">✅ Создано: ' . count($summary['created'] ?? []) . '</span>
            <span class="warn">🔍 Найдено: ' . count($summary['found'] ?? []) . '</span>
            <span class="err">❌ Ошибок: ' . count($summary['errors'] ?? []) . '</span>
            <span>⏱ Время: ' . ($summary['duration'] ?? 0) . ' сек.</span>
        </div>';

        if (!empty($summary['found'])) {
            $html .= '<div class="section"><h4>🔍 Найдено существующих компаний (' . count($summary['found']) . ')</h4>
            <table><tr><th>ID</th><th>TITLE</th></tr>';

            foreach (array_slice($summary['found'], 0, 50) as $item) {
                $html .= sprintf(
                    '<tr><td>%s</td><td>%s</td></tr>',
                    htmlspecialchars($item['id'] ?? ''),
                    htmlspecialchars($item['title'] ?? '')
                );
            }

            if (count($summary['found']) > 50) {
                $html .= '<tr><td colspan="2"><em>... и ещё ' . (count($summary['found']) - 50) . '</em></td></tr>';
            }
            $html .= '</table></div>';
        }

        // Ошибки
        if (!empty($summary['errors'])) {
            $html .= '<div class="section"><h4>❌ Ошибки (' . count($summary['errors']) . ')</h4>
                <table><tr><th>ЛС / External ID</th><th>Ошибка</th><th>Этап</th></tr>';
            foreach (array_slice($summary['errors'], 0, 50) as $err) {
                $html .= sprintf(
                    '<tr><td>%s</td><td>%s</td><td>%s</td></tr>',
                    htmlspecialchars($err['accountNumber'] ?? $err['external_id'] ?? 'N/A'),
                    htmlspecialchars($err['error'] ?? $err['exception'] ?? 'Unknown'),
                    htmlspecialchars($err['step'] ?? '')
                );
            }
            if (count($summary['errors']) > 50) {
                $html .= '<tr><td colspan="3"><em>... и ещё ' . (count($summary['errors']) - 50) . ' ошибок</em></td></tr>';
            }
            $html .= '</table></div>';
        }

        // Футер
        $html .= '<div class="footer">
        <p>🤖 Автоматическое уведомление от интеграции ЧИБ → Битрикс24</p>
        <p>Время генерации: ' . date('Y-m-d H:i:s') . '</p>
    </div></body></html>';

        return $html;
    }
}

?>