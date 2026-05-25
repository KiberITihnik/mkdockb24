<?php
namespace Local\Services\VerifyMultiFieldsContact;

use Bitrix\Main\Loader;
use Bitrix\Crm\ContactTable;
use Bitrix\Crm\ItemIdentifier;
use Bitrix\Crm\Service\Container;
use Bitrix\Crm\RelationManager;
use Bitrix\Crm\FieldMultiTable;
use Local\Integrations\Tools\Loggers\LogToFile;
use Local\Services\VerifyMultiFieldsContact\VerifyContactAndDealCard;

use CCrmOwnerType;
use CCrmFieldMulti;

use Bitrix\Highloadblock\HighloadBlockTable;

class addVerifyDealCardService
{
    private const DEAL_CARD_URL = 'crm/deal/details/';
    private const CONTACT = 3;
    private const ELS = 136;
    private const HIGHLOAD_BLOCK = 5;
    private const TECHNICAL_CONTACT_ID = "4287072";
    private const LOG = '/home/bitrix/www/local/log/verifyMultiFieldsContact/addVerifyDealCard.log';

    private const CLIENT_PHONE_FIELD = 'UF_CRM_1616509023760';
    private const CLIENT_EMAIL_FIELD = 'UF_CRM_1616747432915';

    public static function onCrmEntityEditorInitializeVerify()
    {
        global $APPLICATION;
        $isNeedUrl = (strpos($APPLICATION->GetCurDir(), self::DEAL_CARD_URL) !== false);
        if (!$isNeedUrl) return;

        $asset = \Bitrix\Main\Page\Asset::getInstance();
        $asset->addString('<script> BX.ready( function () { BX.VerifyContact.main(); }); </script>');
    }

    public static function getAllElementsList($entityId, $entityTypeId) : array         // AJAX Call
    {
        $companyArray = [];

        if ($entityTypeId === 'Company') {
            // Получаем дочерние элементы компании
            $companyArray = self::getChildElementsForEntity(\CCrmOwnerType::Company, $entityId);
        } elseif ($entityTypeId == self::ELS) {
            // Получаем массив компаний для ELS
            $companyArray = self::getCompanyArray($entityTypeId, $entityId);
        } else {
            // Работа через карточку сделки
            $dealParentsClear = self::getDealParents($entityId);

            if (isset($dealParentsClear[self::ELS])) {
                // Получаем компании для ELS из сделки
                $companyArray = self::getCompanyArray(self::ELS, $dealParentsClear[self::ELS]);
            } elseif (isset($dealParentsClear[4])) {
                // Получаем дочерние элементы компании из сделки
                $companyArray = self::getChildElementsForEntity(\CCrmOwnerType::Company, $dealParentsClear[4]);
            }
        }

        $contactIdArray = [];
        foreach ($companyArray as $child) {
            if ($child->getEntityTypeId() === self::CONTACT) {
                $contactIdArray[] = $child->getEntityId();
            }
        }
        $list = self::getNumberPnoneAndNameIsContact($contactIdArray);
        $result = self::filterElemenst($list);
        return $result;
    }

    private static function getCompanyArray($entityTypeId, $entityId)
    {
        $child = new ItemIdentifier($entityTypeId, $entityId);
        $childs = Container::getInstance()->getRelationManager()->getChildElements($child);

        $companyArray = [];
        foreach ($childs as $child) {
            if ($child->getEntityTypeId() === 4) {
                // Получаем дочерние элементы для компании
                $companyArray = array_merge($companyArray, self::getChildElementsForEntity(\CCrmOwnerType::Company, $child->getEntityId()));
            }
        }
        return $companyArray;
    }

    private static function getChildElementsForEntity($entityType, $entityId)
    {
        $identifier = new ItemIdentifier($entityType, $entityId);
        return Container::getInstance()->getRelationManager()->getChildElements($identifier);
    }
    private static function getParentElementsForEntity($entityType, $entityId)
    {
        $identifier = new ItemIdentifier($entityType, $entityId);
        return Container::getInstance()->getRelationManager()->getParentElements($identifier);
    }

    private static function getDealParents(int $entityId): array
    {
        $logger = self::getLogger("addVerifyDealCard.log");
        // Если ID некорректный, возвращаем пустой массив, не доходя до ошибки ядра
        if ($entityId <= 0) {
            // Здесь можно добавить лог, чтобы понять, КТО присылает пустой ID
            self::getLogger("addVerifyDealCard.log")->logData("Empty entityId in getDealParents", [], true);
            return [];
        }
        $dealParentsClear = [];

        try {
            $parent = new \Bitrix\Crm\ItemIdentifier(\CCrmOwnerType::Deal, $entityId);
            $dealParents = \Bitrix\Crm\Service\Container::getInstance()
                ->getRelationManager()
                ->getParentElements($parent);

            foreach ($dealParents as $p) {
                $dealParentsClear[$p->getEntityTypeId()] = $p->getEntityId();
            }
        } catch (\Exception $e) {
            // На случай, если RelationManager по какой-то причине не сможет отработать
             self::getLogger("addVerifyDealCard.log")->logData("Error in getDealParents: ", [$e->getMessage()], true);
        }

        return $dealParentsClear;
    }

    private static function filterElemenst(&$list) {
        $regexp = '/^\s?(\+\s?7|7|8)([- ()]*\d){10}(?:\s.*)?$/';

        foreach ($list as $key => &$item) {
            if (isset($item['FIELD_MULTI']) && is_array($item['FIELD_MULTI'])) {
                $removeItem = false;

                foreach ($item['FIELD_MULTI'] as $field) {
                    if (isset($field['TYPE_ID']) && $field['TYPE_ID'] == 'PHONE' && isset($field['VALUE'])) {
                        $phone = trim($field['VALUE']);

                        if (!preg_match($regexp, $phone)) {
                            $removeItem = true;
                            break;
                        }

                        $cleaned = preg_replace('/[^()0-9]/', '', $phone);
                        if ($cleaned === "()" || $cleaned === "") {
                            $removeItem = true;
                            break;
                        }
                    }
                }

                if ($removeItem || (isset($item['ID']) && $item['ID'] == self::TECHNICAL_CONTACT_ID)) {
                    unset($list[$key]);
                    $list = array_values($list);
                }
            }
        }
        return $list;
    }
    public static function updateVerify($data): array         // AJAX Call
    {
        $result = [];
        $hlblock = HighloadBlockTable::getById(self::HIGHLOAD_BLOCK)->fetch();
        if (!$hlblock) {
            return $result;
        }

        foreach ($data as &$dataElement) {
            $contactId = $dataElement['ID'];

            $fields = VerifyContactAndDealCard::getFieldMultiContact($contactId);

            foreach ($fields as $field) {
                if ($field['VALUE'] === $dataElement['VALUE']) {
                    if ($field['TYPE_ID'] === CCrmFieldMulti::PHONE) {
                        $dataElement['ID_PHONE'] = $field['ID'];
                    } elseif ($field['TYPE_ID'] === CCrmFieldMulti::EMAIL) {
                        $dataElement['ID_EMAIL'] = $field['ID'];
                    }
                }
            }
        }

        $hlentity = HighloadBlockTable::compileEntity($hlblock);
        $entityDataClass = $hlentity->getDataClass();

        $existingPhones = [];
        $existingPhonesList = $entityDataClass::getList([
            'select' => ['ID', 'UF_CONTACT_ID', 'UF_VERIFY', 'UF_VALUE', 'UF_TYPE', 'UF_VALUE_ID'],
        ]);

        foreach ($existingPhonesList as $existingPhone) {
            $existingPhones[$existingPhone['UF_CONTACT_ID']][$existingPhone['UF_VALUE_ID']] = $existingPhone['ID'];
        }

        foreach ($data as $phoneData) {
            $valueId = null;

            if (empty($phoneData['VALUE']) || $phoneData['VALUE'] === "Незаполнено" || $phoneData['VALUE'] === "Не заполнено") {
                continue;
            }

            if ($phoneData['TYPE_ID'] == 'EMAIL') {
                $phoneId = $existingPhones[$phoneData['ID']][$phoneData['ID_EMAIL']] ?? null;
                $valueId = $phoneData['ID_EMAIL'];
            } elseif ($phoneData['TYPE_ID'] == 'PHONE') {
                $phoneId = $existingPhones[$phoneData['ID']][$phoneData['ID_PHONE']] ?? null;
                $valueId = $phoneData['ID_PHONE'];
            }

            if ($phoneData['VERIFY']) {
                $contactFactory = Container::getInstance()->getFactory(CCrmOwnerType::Contact);
                if (!empty($contactFactory)) {
                    $contactItem = $contactFactory->getItem($phoneData['ID'], ['ID']);
                    if (!empty($contactItem)) {
                        $contactItem->setOpened(true);
                        $updateOperation = $contactFactory->getUpdateOperation($contactItem)
                            ->disableFieldProcession()
                            ->disableAutomation()
                            ->disableBizProc()
                            ->disableCheckAccess();
                        $updateOperation->launch();
                    }
                }
            }

            if ($phoneId) {

                $updateResult = $entityDataClass::update($phoneId, array(
                    'UF_VERIFY' => $phoneData['VERIFY'],
                    'UF_VALUE' => $phoneData['VALUE']
                ));

                if ($updateResult->isSuccess()) {
                    $result[] = array(
                        'ID' => $phoneId,
                        'UF_TYPE' => $phoneData['TYPE_ID'],
                        'UF_CONTACT_ID' => $phoneData['ID'],
                        'UF_VALUE' => $phoneData['VALUE'],
                        'UF_VALUE_ID' => $valueId,
                        'UPDATE' => true
                    );
                }
            } else {
                $addResult = $entityDataClass::add(array(
                    'UF_CONTACT_ID' => $phoneData['ID'],
                    'UF_TYPE' => $phoneData['TYPE_ID'],
                    'UF_VALUE' => $phoneData['VALUE'],
                    'UF_VERIFY' => $phoneData['VERIFY'],
                    'UF_VALUE_ID' => $valueId,
                ));

                if ($addResult->isSuccess()) {
                    $result[] = array(
                        'ID' => $addResult->getId(),
                        'UF_TYPE' => $phoneData['TYPE_ID'],
                        'UF_CONTACT_ID' => $phoneData['ID'],
                        'UF_VALUE' => $phoneData['VALUE'],
                        'UF_VALUE_ID' => $valueId,
                        'ADD' => true
                    );
                }
            }
        }

        return $result;
    }

    public static function deleteContacts($deleteContactsArray): array // AJAX Call
    {
        $deletedContactIds = [];
        foreach ($deleteContactsArray as $contact) {
            if ($contact['TYPE_ID'] === 'PHONE') {
                $deletedContactIds[] = $contact['ID_PHONE'];
            } elseif ($contact['TYPE_ID'] === 'EMAIL') {
                $deletedContactIds[] = $contact['ID_EMAIL'];
            }
        }

        foreach ($deletedContactIds as $id) {
            $multi = new \CCrmFieldMulti();

            $clearResult = $multi->Delete(
                $id,
                ['ENABLE_NOTIFICATION' => true]
            );
        }

        if (Loader::includeModule('highloadblock')) {
            $result = [];

            $hlblock = HighloadBlockTable::getById(self::HIGHLOAD_BLOCK)->fetch();
            if (!$hlblock) {
                return $result;
            }

            $hlentity = HighloadBlockTable::compileEntity($hlblock);
            $entityDataClass = $hlentity->getDataClass();

            foreach ($deleteContactsArray as $deleteData) {
                $existingPhonesList = $entityDataClass::getList([
                    'select' => ['ID', 'UF_CONTACT_ID', 'UF_VERIFY', 'UF_VALUE', 'UF_TYPE'],
                    'filter' => ['UF_VALUE' => $deleteData],
                ]);

                foreach ($existingPhonesList as $existingPhone) {
                    $result = $entityDataClass::delete($existingPhone['ID']);
                }
            }
        }
        return $deletedContactIds;
    }

    public static function addContacts($data, $companyId, $dealId): array // AJAX Call
    {
        $rebuildContactsArray = self::rebuildContacts($data);

        $resultPhoneEmail = [
            'PHONE' => '',
            'EMAIL' => ''
        ];

        foreach ($rebuildContactsArray as $contact) {
            // Собираем телефоны
            if (isset($contact['PHONE'])) {
                foreach ($contact['PHONE'] as $phone) {
                    $resultPhoneEmail['PHONE'] .= $phone['VALUE'] . ',';
                }
            }

            // Собираем email
            if (isset($contact['EMAIL'])) {
                foreach ($contact['EMAIL'] as $email) {
                    $resultPhoneEmail['EMAIL'] .= $email['VALUE'] . ',';
                }
            }
        }

        $resultPhoneEmail['PHONE'] = rtrim($resultPhoneEmail['PHONE'], ',');
        $resultPhoneEmail['EMAIL'] = rtrim($resultPhoneEmail['EMAIL'], ',');

        $contactIds = [];

        foreach ($rebuildContactsArray as $key => $item) {
            $cleanedFields = self::getCleanedContactFields($item['ID']);

            if ($item['ID'] === '0') {
                $contactId = self::addNewContact($item, $companyId);

                $rebuildContactsArray[$key]['ID'] = $contactId;
                $contactOld = $rebuildContactsArray[$key];
                // Удаляем старый элемент
                unset($rebuildContactsArray[$key]);
                // Присваиваем новый ключ элементу
                $rebuildContactsArray[$contactId] = $contactOld;

                if ($contactId) {
                    $contactIds[] = array('name' => $item['NAME'], 'contactId' => (string)$contactId);
                }
            } else {
                $contactId = $item['ID'];

                $contactFields = [
                    "FM" => [],
                ];

                foreach ($item['PHONE'] as $phone) {
                    $phoneData = [
                        "VALUE" => $phone['VALUE'],
                        "VALUE_TYPE" => "WORK",
                    ];
                    if ($phone['ID_PHONE'] !== "0") {
                        $phoneData["ID"] = $phone['ID_PHONE'];
                    }
                    $contactFields["FM"]["PHONE"][] = $phoneData;
                }

                foreach ($item['EMAIL'] as $email) {
                    $emailData = [
                        "VALUE" => $email['VALUE'],
                        "VALUE_TYPE" => "WORK",
                    ];
                    if ($email['ID_EMAIL'] !== "0") {
                        $emailData["ID"] = $email['ID_EMAIL'];
                    }
                    $contactFields["FM"]["EMAIL"][] = $emailData;
                }

                $contactFields['COMPANY_ID'] = $companyId;
                $contactFields['NAME'] = $item['NAME'];
                $contactFields['LAST_NAME'] = '';
                $contactFields['SECOND_NAME'] = '';

                if (!empty($contactFields["FM"]["PHONE"]) || !empty($contactFields["FM"]["EMAIL"])) {
                    $contactEntity = new \CCrmContact(true);

                    $isUpdateSuccess = $contactEntity->Update(
                        $contactId,
                        $contactFields,
                        true,
                        [
                            'CURRENT_USER' => Container::getInstance()->getContext()->getUserId(),
                            'IS_SYSTEM_ACTION' => false,
                            'ENABLE_DUP_INDEX_INVALIDATION' => true,
                            'REGISTER_SONET_EVENT' => true,
                            'DISABLE_USER_FIELD_CHECK' => false,
                            'DISABLE_REQUIRED_USER_FIELD_CHECK' => false,
                        ]
                    );

                    if ($contactId) {
                        $contactIds[] = array('name' => $item['NAME'], 'contactId' => (string)$contactId);
                    }
                }
            }
        }
        foreach ($rebuildContactsArray as $item) {
            foreach ($data as &$dataItem) {
                if ($dataItem['ID'] === '0' && $dataItem['NAME'] == $item['NAME']) {
                    $dataItem['ID'] = $item['ID'];
                }
            }
        }

        $updateVerify = self::updateVerify($data);
        $result = array(
            'ROWS' => array(),
            'IDS' => array()
        );

        foreach ($data as $item) {
            $result['ROWS'][] = $item;
        }

        foreach ($contactIds as $contact) {
            $result['IDS'][] = $contact;
        }

        if (empty($companyId)) {
            //обновление номера и емейла при редактировании сделки
            $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
            $deal = $factory->getItem($dealId);

            if (!empty($resultPhoneEmail['PHONE'])) {
                $deal->set(self::CLIENT_PHONE_FIELD, $resultPhoneEmail['PHONE']);
            } else {
                $deal->set(self::CLIENT_PHONE_FIELD, '');
            }
            if (!empty($resultPhoneEmail['EMAIL'])) {
                $deal->set(self::CLIENT_EMAIL_FIELD, $resultPhoneEmail['EMAIL']);
            } else {
                $deal->set(self::CLIENT_EMAIL_FIELD, '');
            }

            $operation = $factory->getUpdateOperation($deal);
            $operation->disableCheckAccess();
            $operation->launch();

            $contactIds = array_keys($rebuildContactsArray);
            $contactIdsStr = implode('; ', $contactIds);

            self::updateContactsForDeal($dealId, '', $contactIdsStr);
        }

        return $result;
    }

    //Создание нового контакта в битрикс
    public static function addNewContact($item, $companyId){
        $contact = new \CCrmContact(false);
        $fields = array(
            "NAME" => $item['NAME'],
            "COMPANY_ID" => $companyId,
            "FM" => [
                "PHONE" => [],
                "EMAIL" => [],
            ],
        );

        foreach ($item['PHONE'] as $phone) {
            $fields['FM']['PHONE'][] = [
                "VALUE" => $phone['VALUE'],
                "VALUE_TYPE" => "WORK",
            ];
        }
        foreach ($item['EMAIL'] as $email) {
            $fields['FM']['EMAIL'][] = [
                "VALUE" => $email['VALUE'],
                "VALUE_TYPE" => "WORK",
            ];
        }

        $contactId = $contact->Add($fields);
        return $contactId;
    }

    public static function getCleanedContactFields($contactId)
    {
        $rsFields = FieldMultiTable::getList(array(
            'filter' => array(
                '=ENTITY_ID' => 'CONTACT',
                '=ELEMENT_ID' => $contactId,
            ),
        ));

        $cleanedFields = [];

        while ($field = $rsFields->fetch()) {
            $value = $field['VALUE'];

            if ($field['TYPE_ID'] === 'PHONE' && (empty($value) || trim($value) === '')) {
                FieldMultiTable::delete($field['ID']);
            } elseif ($field['TYPE_ID'] === 'EMAIL' && (empty($value) || trim($value) === '' || $value === 'Не заполнено')) {
                FieldMultiTable::delete($field['ID']);
            } else {
                $cleanedFields[] = $field;
            }
        }

        return $cleanedFields;
    }

    //Вызов по бизнес процессу Обращение. Обновление контактов обращения
    public static function updateContactsForDeal($dealId, $contactData, $contactIDs)
    {
        $contactIDsArray = explode(';', $contactIDs);

        if (!empty($contactData)) {
            $decodedData = array_map(function ($contact) {
                return $contact['contactId'];
            }, $contactData);

            $decodedData = array_unique($decodedData);

            $fields = array(
                'CONTACT_IDS' => $decodedData,
            );
        } else {
            $fields = array(
                'CONTACT_IDS' => $contactIDsArray,
            );
        }

        $deal = new \CCrmDeal();

        $result = $deal->Update($dealId, $fields);

        self::deleteConnectionContact($contactData);
    }

    //удаление связей контакта с обьектами
    public static function deleteConnectionContact($contactData) {
        foreach ($contactData as $data) {
            if (isset($data['contactId']) && $data['contactId'] == self::TECHNICAL_CONTACT_ID) {

                $child = new ItemIdentifier(\CCrmOwnerType::Contact, self::TECHNICAL_CONTACT_ID);
                $relationManager = Container::getInstance()->getRelationManager();
                $childs = $relationManager->getParentElements($child);

                if (!empty($childs)) {
                    foreach ($childs as $parent) {
                        $relationManager->unbindItems($parent, $child);
                    }
                }

                break;
            }
        }
    }

    public static function getNumberPnoneAndNameIsContact($contactIdArray)
    {
        //file_put_contents('/home/bitrix/www/local/log/services/verify.log', '$contactIdArray' . print_r($contactIdArray, true) . PHP_EOL, FILE_APPEND);

        if (!Loader::includeModule('crm')) {
            die('Модуль CRM не установлен');
        }

        $result = [];

        $contactDataArray = ContactTable::getList([
            'select' => ['ID', 'NAME', 'LAST_NAME', 'SECOND_NAME', 'OPENED'],
            'filter' => ['=ID' => $contactIdArray, '=OPENED' => 'Y']
        ])->fetchAll();

        $fieldMultiArray = [];
        $resFieldMulti = FieldMultiTable::getList([
            'filter' => [
                '=ENTITY_ID' => \CCrmOwnerType::ContactName,
                '=ELEMENT_ID' => $contactIdArray,
                '=TYPE_ID' => [CCrmFieldMulti::PHONE, CCrmFieldMulti::EMAIL]
            ]
        ]);

        while ($multifield = $resFieldMulti->fetch()) {
            //file_put_contents('/home/bitrix/www/local/log/services/verify.log', '$multifield' . print_r($multifield, true) . PHP_EOL, FILE_APPEND);

            $value = $multifield['VALUE'];
            if ($multifield['TYPE_ID'] === 'PHONE' && (empty($value) || trim($value) === '')) {
                FieldMultiTable::delete($multifield['ID']);
            } elseif ($multifield['TYPE_ID'] === 'EMAIL' && (empty($value) || trim($value) === '' || $value === 'Не заполнено')) {
                FieldMultiTable::delete($multifield['ID']);
            } else {
                $fieldMultiArray[$multifield['ELEMENT_ID']][] = [
                    'ID' => $multifield['ID'],
                    'TYPE_ID' => $multifield['TYPE_ID'],
                    'VALUE' => $value,
                    'VERIFY' => '0'
                ];
            }
        }

        foreach ($contactDataArray as $contactData) {
            file_put_contents('/home/bitrix/www/local/log/services/verify.log', '$contactData' . print_r($contactData, true) . PHP_EOL, FILE_APPEND);

            $contactInfo = [
                'ID' => $contactData['ID'],
                'VALUE' => trim($contactData['LAST_NAME']) . ' ' . trim($contactData['NAME']) . ' ' . trim($contactData['SECOND_NAME']),
                'FIELD_MULTI' => $fieldMultiArray[$contactData['ID']] ?? []
            ];

            $result[] = $contactInfo;
        }

        $result = self::getPhoneNumberVerification($result);
        return $result;
    }

    public static function getPhoneNumberVerification($result)
    {
        $hlblock = HighloadBlockTable::getById(self::HIGHLOAD_BLOCK)->fetch();
        if (!$hlblock) {
            return $result;
        }

        $hlentity = HighloadBlockTable::compileEntity($hlblock);
        $entityDataClass = $hlentity->getDataClass();

        foreach ($result as &$item) {
            foreach ($item['FIELD_MULTI'] as &$field) {

                $filter = [
                    'filter' => [
                        '=UF_VALUE' => $field['VALUE'],
                        '=UF_CONTACT_ID' => intval($item['ID'])
                    ]
                ];

                $verificationData = $entityDataClass::getList($filter)->fetch();
                $field['VERIFY'] = $verificationData['UF_VERIFY'];

            }
            unset($field);
        }

        unset($item);
        return $result;
    }

    public static function rebuildContacts($data)
    {
        $newData = [];

        foreach ($data as $item) {
            $id = $item['ID'];

            if (!isset($newData[$id])) {
                $newData[$id] = ['ID' => $id, 'NAME' => $item['NAME']];
            }

            $typeId = $item['TYPE_ID'];

            if (!isset($newData[$id][$typeId])) {
                $newData[$id][$typeId] = [];
            }

            $newData[$id][$typeId][] = $item;
        }

        return $newData;
    }
    private static function getLogger($logFileName) {
        $logDir = $_SERVER["DOCUMENT_ROOT"] . '/local/log/service/verifyMultiFieldsContact/';

        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        return new LogToFile($logDir . $logFileName);
    }
}