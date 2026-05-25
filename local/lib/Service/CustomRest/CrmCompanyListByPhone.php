<?php

namespace Local\Service\CustomRest;

use Bitrix\Crm\EntityAdapterFactory;
use Bitrix\Crm\Integrity\ContactDuplicateChecker;
use Bitrix\Crm\Integrity\Duplicate;
use Bitrix\Crm\Integrity\DuplicateEntity;
use Bitrix\Crm\Integrity\DuplicateSearchParams;
use Bitrix\Crm\RequisiteAddress;
use Bitrix\Crm\Service\Container;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\ArgumentTypeException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use Bitrix\Rest\RestException;
use CCrmOwnerType;
use CRestServer;

class CrmCompanyListByPhone
{

    /**
     * Метод возвращает информацию о компаниях в разрезе ЕЛС по номеру телефона.
     *
     * @param $query
     * @param $n
     * @param CRestServer $server
     * @return array
     * @throws ArgumentException
     * @throws ArgumentTypeException
     * @throws LoaderException
     * @throws ObjectPropertyException
     * @throws RestException
     * @throws SystemException
     */
    public static function getCompanyListByPhone($query, $n, CRestServer $server): array
    {
        if (empty($query['PHONE'])) {
            throw new RestException(
                'Параметр [PHONE] не может быть пустым.',
                'NULL_PHONE',
                CRestServer::STATUS_WRONG_REQUEST
            );
        }

        $companyFilter = [];
        switch ($query['TYPE']) {
            case 'FL':
                $companyFilter['UF_CRM_1614584657198'] = 124;
                break;
            case 'UL':
                $companyFilter['UF_CRM_1614584657198'] = 125;
                break;
            default:
                throw new RestException(
                    'Параметр [TYPE] должен содержать одно из след. значений: FL, UL.',
                    'INVALID_TYPE',
                    CRestServer::STATUS_WRONG_REQUEST
                );
        }

        if (!preg_match("#^[+\d]+$#", $query['PHONE'])) {
            throw new RestException(
                'Параметр [PHONE] должен содержать только цифры и/или знак "+".',
                'INVALID_PHONE',
                CRestServer::STATUS_WRONG_REQUEST
            );
        }

        if (isset($query['FIELDS'])) {
            if (is_array($query['FIELDS'])) {
                $select = $query['FIELDS'];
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

        $filter = ['ID' => $contactIds, '!COMPANY_ID' => false];
        unset($contactIds);
        if ($query['ARCHIVE'] === false || $query['ARCHIVE'] === null) {
            $filter['OPENED'] = 'Y';
        }
        $contactItems = $contactFactory->getItems(['filter' => $filter, 'select' => ['COMPANY_BINDINGS']]);
        unset($filter, $contactFactory);
        $companyIds = [];
        foreach ($contactItems as $contactItem) {
            if (empty($contactItem->getCompanyBindings())) continue;
            foreach ($contactItem->getCompanyBindings() as $companyBinding) {
                if (!in_array($companyBinding['COMPANY_ID'], $companyIds)) $companyIds[] = $companyBinding['COMPANY_ID'];
            }
        }
        unset($contactItems, $contactItem, $companyBinding);

        if (empty($companyIds)) {
            return [];
        }

        $companyFactory = Container::getInstance()->getFactory(CCrmOwnerType::Company);
        if (empty($companyFactory)) {
            throw new RestException(
                'Не удалось получить фабрику компании.',
                'NULL_FACTORY',
                CRestServer::STATUS_INTERNAL
            );
        }

        if (in_array('ID', $select)) {
            $companiesByElsIdSelect = $select;
        } else {
            $companiesByElsIdSelect = array_merge($select, ['ID']);
        }
        if (in_array('PARENT_ID_136', $companiesByElsIdSelect)) {
            $companiesByIdSelect = $companiesByElsIdSelect;
        } else {
            $companiesByIdSelect = array_merge($companiesByElsIdSelect, ['PARENT_ID_136']);
        }
        $companiesByIdFilter = array_merge($companyFilter, ['ID' => $companyIds]);

        $companiesById = $companyFactory->getItems(['filter' => $companiesByIdFilter, 'select' => $companiesByIdSelect]);
        unset($companyIds, $companiesByIdFilter, $companiesByIdSelect);

        $allCompanies = [];
        foreach ($companiesById as $companyById) {
            if (!empty($companyById['PARENT_ID_136'])) {
                $companiesByElsId = $companyFactory->getItems(['filter' => ['PARENT_ID_136' => $companyById['PARENT_ID_136']], 'select' => $companiesByElsIdSelect]);
                foreach ($companiesByElsId as $companyByElsId) {
                    if (!array_key_exists($companyByElsId['ID'], $allCompanies)) $allCompanies[$companyByElsId['ID']] = $companyByElsId;
                }
            } else {
                if (!array_key_exists($companyById['ID'], $allCompanies)) $allCompanies[$companyById['ID']] = $companyById;
            }
        }

        $result = [];
        foreach ($allCompanies as $company) {
            $companyData = $company->getCompatibleData();
            if ($select == ['*'] || empty($select)) {
                $result[] = $companyData;
            } else {
                $clearCompanyData = [];
                foreach ($companyData as $fieldName => $fieldValue) {
                    if (in_array($fieldName, $select)) {
                        if ($fieldName == 'ADDRESS') {
                            $clearCompanyData['ADDRESS'] = self::getFirstAddress([$companyData['ID']]);
                        } else {
                            $clearCompanyData[$fieldName] = $fieldValue;
                        }
                    }
                }
                $result[] = $clearCompanyData;
            }
        }
        return $result;
    }

    private static function getFirstAddress(array $companyIds): string
    {
        $result = '';

        $arrRequisiteAddress = RequisiteAddress::getByEntities(CCrmOwnerType::Company, $companyIds);
        if (!is_array($arrRequisiteAddress)  || empty($arrRequisiteAddress)) return $result;

        foreach ($arrRequisiteAddress as $arrAddresses1) {
            if (!is_array($arrAddresses1) || empty($arrAddresses1)) continue;
            foreach ($arrAddresses1 as $arrAddresses2) {
                if (!is_array($arrAddresses2) || empty($arrAddresses2)) continue;
                foreach ($arrAddresses2 as $arrAddresses3) {
                    if (!empty($arrAddresses3['ADDRESS_1'])) $result = $arrAddresses3['ADDRESS_1'];
                    break;
                }
                break;
            }
            break;
        }
        return $result;
    }
}