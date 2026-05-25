<?php

namespace Local\Services\VerifyMultiFieldsContact;

use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime;
use Bitrix\Crm\FieldMultiTable;
use CCrmOwnerType;
use CCrmFieldMulti;

class VerifyContactAndDealCard
{
    const HIGHLOAD_BLOCK = 5;

    public function __construct($postData)
    {
        if (!Loader::includeModule('crm')) {
            die('Модуль CRM не установлен');
        }
        if (!Loader::includeModule('highloadblock')) {
            die('Модуль highloadblock не установлен');
        }

        $this->processRequest($postData);
    }

    /**
     * Обрабатывает входящий POST-запрос.
     * @param array $postData
     */
    public static function processRequest($postData)
    {
        $data = $postData;

        // Проверка наличия ключей
        $phonesArray = isset($data["phone"]) ? $data["phone"] : [];
        foreach ($phonesArray as &$phoneRecord) {
            $phoneRecord['phone'] = preg_replace('/[\s\-]/', '', $phoneRecord['phone']);
        }

        $emailsArray = isset($data["email"]) ? $data["email"] : [];
        $phonesAndEmailsArray = array_merge($phonesArray, $emailsArray);

        $verifyValue = isset($data["verifyValue"]) ? $data["verifyValue"] : null;
        $valueBeforeChange = isset($data["valueBeforeChange"]) ? intval($data["valueBeforeChange"]) : null;

        foreach ($phonesAndEmailsArray as $item) {
            $contactId = $item['contactId'];
            $type = isset($item['phone']) ? 'PHONE' : 'EMAIL';
            $value = isset($item['phone']) ? $item['phone'] : $item['email'];
            $verify = isset($item['verify']) ? intval($item['verify']) : null;

            if (empty($value) || $value === "Незаполнено" || $value === "Не заполнено") {
                continue;
            }

            $fieldMultiContactArray = self::getFieldMultiContact($contactId);

            if (!empty($item['valueId'])) {
                $valueId = $item['valueId'];
            } else {
                $valueId = self::getContactValueId($value, $fieldMultiContactArray);
            }

            $result = self::handlerContactPhoneOrEmail($contactId, $value, $type, $verifyValue, $valueBeforeChange, $verify, $valueId);
            $results[] = $result;
        }

        return $results;
    }

    public static function handlerContactPhoneOrEmail($contactId, $valueContact, $type, $verifyValue, $valueBeforeChange, $verify, $valueId)
    {
        $hlblock = \Bitrix\Highloadblock\HighloadBlockTable::getById(self::HIGHLOAD_BLOCK)->fetch();
        if (!$hlblock) {
            return false;
        }

        $entity = \Bitrix\Highloadblock\HighloadBlockTable::compileEntity($hlblock);
        $entityDataClass = $entity->getDataClass();

        // Проверяем существование контакта в хайлоад блоке
        $existingContact = self::getExistingContact($entityDataClass, $contactId, $valueId, $type);

        if (!$existingContact) {
            return self::addNewContact($entityDataClass, $contactId, $valueContact, $type, $verifyValue, $valueBeforeChange, $verify, $valueId);
        } else {
            if ($valueContact === "") {
                $deleteResult = self::deleteContact($entityDataClass, $existingContact['ID']);
            }
            return self::updateContact($entityDataClass, $existingContact, $valueBeforeChange, $verify, $verifyValue, $valueId, $valueContact);
        }
    }

    // Получение существующего контакта
    private static function getExistingContact($entityDataClass, $contactId, $valueId, $type)
    {
        $result = $entityDataClass::getList([
            'filter' => [
                '=UF_CONTACT_ID' => $contactId,
                '=UF_VALUE_ID' => $valueId,
                '=UF_TYPE' => $type
            ],
            'select' => ['ID', 'UF_CONTACT_ID', 'UF_VERIFY', 'UF_VALUE', 'UF_TYPE', 'UF_VALUE_ID'],
            'limit' => 1
        ]);

        return $result->fetch();
    }

    // Добавление нового контакта
    private static function addNewContact($entityDataClass, $contactId, $valueContact, $type, $verifyValue, $valueBeforeChange, $verify, $valueId)
    {
        $fields = [
            'UF_CONTACT_ID' => $contactId,
            'UF_TYPE' => $type,
            'UF_VALUE' => $valueContact,
            'UF_VERIFY' => ($valueBeforeChange === 2) ? $verify : $verifyValue,
            'UF_VALUE_ID' => $valueId,
        ];

        $addResult = $entityDataClass::add($fields);

        if ($addResult->isSuccess()) {
            $addedContactId = $addResult->getId();
            $addedContact = $entityDataClass::getById($addedContactId)->fetch();

            return $addedContact ? $addedContact : false;
        } else {
            return false;
        }
    }

    private static function updateContact($entityDataClass, $existingContact, $valueBeforeChange, $verify, $verifyValue, $valueId, $valueContact)
    {
        if ($valueBeforeChange === 0 || $valueBeforeChange === 2) {
            $logMessage = '$valueBeforeChange === ' . $valueBeforeChange . ' = ' . print_r('', true);

            if ($valueBeforeChange === 0) {
                $verifyValue = ($verifyValue === true) ? true : false;
            }

            $updateData = [
                'UF_VERIFY' => ($valueBeforeChange === 0) ? $verifyValue : $verify,
                'UF_VALUE' => $valueContact,
                'UF_VALUE_ID' => $valueId,
            ];

            $updateResult = $entityDataClass::update($existingContact['ID'], $updateData);

            if ($updateResult->isSuccess()) {
                return $entityDataClass::getById($existingContact['ID'])->fetch();
            } else {
                return false;
            }
        }

        return $existingContact;
    }

    private static function deleteContact($entityDataClass, $contactId)
    {
        $result = $entityDataClass::delete($contactId);

        if ($result->isSuccess()) {
            return true;
        } else {
            return false;
        }
    }

    public static function getFieldMultiContact($contactId): array
    {
        $multifields = [];
        $resFieldMulti = FieldMultiTable::getList([
            'filter' => [
                '=ENTITY_ID' => CCrmOwnerType::ContactName,
                '=ELEMENT_ID' => $contactId,
                '=TYPE_ID' => [CCrmFieldMulti::PHONE, CCrmFieldMulti::EMAIL]
            ]
        ]);

        while ($multifield = $resFieldMulti->fetch()) {
            $multifields[] = $multifield;
        }
        return $multifields;
    }

    private static function getContactValueId($value, $fieldMultiContactArray): string|bool
    {
        foreach ($fieldMultiContactArray as $contact) {
            if ($contact['VALUE'] === $value) {
                return $contact['ID'];
            }
        }
        return false;
    }
}

?>