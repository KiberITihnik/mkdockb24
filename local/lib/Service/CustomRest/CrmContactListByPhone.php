<?php

namespace Local\Service\CustomRest;

use Bitrix\Crm\EntityAdapterFactory;
use Bitrix\Crm\Integrity\ContactDuplicateChecker;
use Bitrix\Crm\Integrity\Duplicate;
use Bitrix\Crm\Integrity\DuplicateEntity;
use Bitrix\Crm\Integrity\DuplicateSearchParams;
use Bitrix\Crm\RequisiteAddress;
use Bitrix\Crm\Service\Container;
use Bitrix\Main\Loader;
use Bitrix\Rest\RestException;
use CCrmOwnerType;
use CRestServer;

class CrmContactListByPhone
{
    public static function getContactListByPhone($query, $n, CRestServer $server): array
    {
        // Проверяем, что параметр [PHONE] заполнен
        if (empty($query['PHONE'])) {
            throw new RestException(
                'Параметр [PHONE] не может быть пустым.',
                'NULL_PHONE',
                CRestServer::STATUS_WRONG_REQUEST
            );
        }

        // Проверяем значение параметра [PHONE] на наличие недопустимых символов
        if (!preg_match("#^[+\d]+$#", $query['PHONE'])) {
            throw new RestException(
                'Параметр [PHONE] должен содержать только цифры и/или знак "+".',
                'INVALID_PHONE',
                CRestServer::STATUS_WRONG_REQUEST
            );
        }

        // Проверяем параметр [FIELDS] и подготавливаем массив полей для выборки
        if (isset($query['FIELDS'])) {
            if (is_array($query['FIELDS'])) {
                $select = $query['FIELDS'];
                if (!empty($select) && !in_array('*', $select) && !in_array('ID', $select)) {
                    $select[] = 'ID';
                }
            } else {
                throw new RestException(
                    'Параметр [FIELDS] должен содержать только массив.',
                    'INVALID_FIELDS',
                    CRestServer::STATUS_INTERNAL
                );
            }
        } else {
            $select = ['*'];
        }

        if ($query['ARCHIVE'] !== true && $query['ARCHIVE'] !== false && $query['ARCHIVE'] !== null) {
            throw new RestException(
                'Параметр [ARCHIVE] может принимать значения true/false.',
                'INVALID_ARCHIVE',
                CRestServer::STATUS_INTERNAL
            );
        }

        if (!Loader::includeModule('crm')) {
            throw new RestException(
                'Не удалось подключить модуль [crm].',
                'NO_CRM',
                CRestServer::STATUS_INTERNAL
            );
        }

        $adapter = EntityAdapterFactory::create([
            'FM' => [
                'PHONE' => [
                    ['VALUE' => $query['PHONE']]
                ]
            ]
        ],
            CCrmOwnerType::Contact
        );
        if (empty($adapter)) {
            throw new RestException(
                'Не удалось создать адаптер для сущности "Контакт".',
                'NULL_ENTITY_ADAPTER',
                CRestServer::STATUS_INTERNAL
            );
        }

        $dups = (new ContactDuplicateChecker())->findDuplicates(
            $adapter,
            new DuplicateSearchParams(['FM.PHONE'])
        );
        unset($adapter);

        $contactIds = [];
        foreach($dups as $dup) {
            if(!($dup instanceof Duplicate)) continue;

            $entities = $dup->getEntities();
            if(!(is_array($entities) && !empty($entities))) continue;

            foreach($entities as $entity) {
                if (!($entity instanceof DuplicateEntity)) continue;
                if ($entity->getEntityTypeID() != CCrmOwnerType::Contact) continue;

                $contactIds[] = $entity->getEntityID();
            }
        }
        unset($dups, $dup, $entities, $entity);

        if (empty($contactIds)) {
            return [];
        }

        $contactFactory = Container::getInstance()->getFactory(CCrmOwnerType::Contact);
        if (empty($contactFactory)) {
            throw new RestException(
                'Не удалось получить фабрику контакта.',
                'NULL_FACTORY',
                CRestServer::STATUS_INTERNAL
            );
        }

        $filter = ['ID' => $contactIds];
        unset($contactIds);
        if ($query['ARCHIVE'] === false || $query['ARCHIVE'] === null) {
            $filter['OPENED'] = 'Y';
        }

        $contactItems = $contactFactory->getItems(['filter' => $filter, 'select' => $select]);
        unset($filter, $contactFactory);

        $result = [];
        foreach ($contactItems as $contactItem) {
            $contactData = $contactItem->getCompatibleData();
            if ($select == ['*'] || empty($select)) {
                $result[] = $contactData;
            } else {
                $clearContactData = [];
                foreach ($contactData as $fieldName => $fieldValue) {
                    if (in_array($fieldName, $select)) {
                        if ($fieldName == 'ADDRESS') {
                            $clearContactData['ADDRESS'] = RequisiteAddress::getByEntities(CCrmOwnerType::Contact, [$contactData['ID']])[$contactData['ID']][$contactData['ID']][1]['ADDRESS_1'];
                        } else {
                            $clearContactData[$fieldName] = $fieldValue;
                        }
                    }
                }
                $result[] = $clearContactData;
            }
        }

        return $result;
    }
}