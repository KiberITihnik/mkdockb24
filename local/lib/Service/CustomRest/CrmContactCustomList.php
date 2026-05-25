<?php

namespace Local\Service\CustomRest;

use Bitrix\Crm\EntityAdapterFactory;
use Bitrix\Crm\FieldMultiTable;
use Bitrix\Crm\Integrity\ContactDuplicateChecker;
use Bitrix\Crm\Integrity\Duplicate;
use Bitrix\Crm\Integrity\DuplicateEntity;
use Bitrix\Crm\Integrity\DuplicateSearchParams;
use Bitrix\Crm\Service\Container;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\ArgumentTypeException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use Bitrix\Main\Type\Date;
use Bitrix\Rest\RestException;
use CCrmOwnerType;
use Countable;
use CRestServer;
use IRestService;
use Bitrix\Crm\Binding\DealContactTable;
use Bitrix\Crm\DealTable;
use Bitrix\Main\ORM\Fields\Relations\Reference;
use Bitrix\Main\ORM\Query\Join;

class CrmContactCustomList extends IRestService
{
    private static array $query;

    /**
     * Возвращает список контактов по фильтру.
     * Является реализацией списочного метода для контактов.
     * Если фильтр содержит параметр "PHONE", то ищет номер телефона в системе дубликатов.
     * Если фильтр содержит параметр "EMAIL", то ищет e-mail в таблице для мультиполей.
     * Если фильтр содержит параметр "IM", то ищет ID аккаунта в таблице для мультиполей.
     *
     * @param $query
     * @param $n
     * @param CRestServer $server
     * @return array|Countable
     * @throws ArgumentException
     * @throws ArgumentTypeException
     * @throws ObjectPropertyException
     * @throws RestException
     * @throws SystemException
     * @throws LoaderException
     */
    public static function getContactList($query, $n, CRestServer $server): Countable|array
    {
        $navData = static::getNavData($n, true);

        self::$query = self::transformKeys($query);
        self::$query['order'] = self::$query['order']?:['ID' => 'ASC'];
        self::$query['offset'] = $navData['offset'];
        self::$query['limit'] = $navData['limit'];

        // Проверяем параметр "filter"
        if (isset(self::$query['filter'])) {
            if (is_array(self::$query['filter'])) {
                self::checkLogicParameter(self::$query['filter']);
                self::findKeysRecursive('PHONE', self::$query['filter']);
                self::findKeysRecursive('EMAIL', self::$query['filter']);
                self::findKeysRecursive('IM', self::$query['filter']);
            } else {
                throw new RestException(
                    'Параметр "filter" должен содержать только массив.',
                    'INVALID_FILTER',
                    CRestServer::STATUS_WRONG_REQUEST
                );
            }
        }

        // Проверяем параметр "select"
        if (isset(self::$query['select'])) {
            if (!is_array(self::$query['select'])) {
                throw new RestException(
                    'Параметр "select" должен содержать только массив.',
                    'INVALID_SELECT',
                    CRestServer::STATUS_WRONG_REQUEST
                );
            }
        }

        if (!Loader::includeModule('crm')) {
            throw new RestException(
                'Не удалось подключить модуль "crm".',
                'NULL_CRM_MODULE',
                CRestServer::STATUS_INTERNAL
            );
        }

        $contactFactory = Container::getInstance()->getFactory(CCrmOwnerType::Contact);
        if (empty($contactFactory)) {
            throw new RestException(
                'Не удалось получить фабрику контакта.',
                'NULL_FACTORY',
                CRestServer::STATUS_INTERNAL
            );
        }

        $contactItems = $contactFactory->getItems(self::$query);
        $totalCount = $contactFactory->getItemsCount(self::$query['filter']);

        $result = [];
        foreach ($contactItems as $contactItem) {
            $clearContactData = [];
            foreach (self::$query['select'] as $fieldName) {
                if (str_contains($fieldName, 'CRM_DEAL')) {
                    $fieldNameParts = explode('.', $fieldName);
                    $crmDealItem = $contactItem->get('CRM_DEAL');
                    if (!empty($crmDealItem)) {
                        $crmDealFieldValue = $crmDealItem->get(end($fieldNameParts));
                        if ($crmDealFieldValue instanceof Date) {
                            $clearContactData[$fieldName] = $crmDealFieldValue->format('c');
                        }
                    }
                } else {
                    if ($fieldName === 'FM') {
                        $clearContactData[$fieldName] = $contactItem->getFm()->getAll();
                    } else {
                        $clearContactData[$fieldName] = $contactItem->get($fieldName);
                    }
                }
            }
            $result[] = $clearContactData;
        }

        return static::setNavData(
            $result,
            [
                "count" => $totalCount,
                "offset" => $navData['offset']
            ]
        );
    }

    /**
     * Приводит все ключи верхнего уровня к нижнему регистру,
     * а все ключи всех вложенных уровней к верхнему регистру.
     *
     * @param $array
     * @return array
     */
    private static function transformKeys($array): array
    {
        // Верхний уровень: ключи в нижний регистр
        $upperLevel = array_change_key_case($array);

        // Обработка вложенных уровней
        array_walk($upperLevel, function(&$value) {
            if (is_array($value)) {
                $value = self::arrayMapRecursive($value);
            }
        });

        return $upperLevel;
    }

    /**
     * Приводит все ключи всех вложенных массивов к верхнему регистру.
     *
     * @param $array
     * @return array
     */
    private static function arrayMapRecursive($array): array
    {
        $result = [];
        foreach ($array as $key => $value) {
            // Вложенные уровни: ключи в верхний регистр
            $newKey = is_string($key) ? strtoupper($key) : $key;

            // Рекурсивная обработка
            $result[$newKey] = is_array($value)
                ? self::arrayMapRecursive($value)
                : $value;
        }
        return $result;
    }

    /**
     * Ищет в многоуровневом массиве ключ $needleKey.
     * Если находит, то вызывает функцию поиска контактов.
     * Иначе ничего не делает.
     *
     * @param $needleKey
     * @param $array
     * @throws ArgumentException
     * @throws ArgumentTypeException
     * @throws ObjectPropertyException
     * @throws RestException
     * @throws SystemException
     */
    private static function findKeysRecursive($needleKey, &$array): void
    {
        foreach ($array as $key => &$value) {
            // Проверяем совпадение ключа
            if ($key === $needleKey) {
                if ($needleKey === 'PHONE') {
                    self::findContactsByPhone($value);
                } elseif ($needleKey === 'EMAIL') {
                    self::findContactsByMultiField('EMAIL', $value);
                } elseif ($needleKey === 'IM') {
                    self::findContactsByMultiField('IM', $value);
                }
            }

            // Рекурсивный обход вложенных массивов
            if (is_array($value)) {
                self::findKeysRecursive($needleKey, $value);
            }
        }
    }

    /**
     * Ищет контакты по номеру телефона.
     *
     * @param string $phoneNumber
     * @throws ArgumentTypeException
     * @throws RestException
     */
    private static function findContactsByPhone(string $phoneNumber): void
    {
        $adapter = EntityAdapterFactory::create([
            'FM' => [
                'PHONE' => [
                    ['VALUE' => $phoneNumber]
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

        self::replaceKeyRecursive(self::$query, 'PHONE', $phoneNumber, $contactIds);
    }

    /**
     * Ищет контакты в таблице мультиполей.
     *
     * @param string $typeId
     * @param string $value
     * @return void
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private static function findContactsByMultiField(string $typeId, string $value): void
    {
        // Поиск в множественных полях контакта
        $elementList = FieldMultiTable::getList([
            'filter' => [
                'ENTITY_ID' => 'CONTACT',
                'TYPE_ID' => $typeId,
                'VALUE' => $value,
            ],
            'select' => ['ELEMENT_ID']
        ])->fetchAll();

        $contactIds = [];
        foreach ($elementList as $element) {
            $contactIds[] = $element['ELEMENT_ID'];
        }

        self::replaceKeyRecursive(self::$query, $typeId, $value, $contactIds);
    }

    /**
     * Заменяет ключ $needleKey и его значение $needleValue на ключ "ID" и значение $newValue.
     *
     * @param array $array
     * @param $needleKey
     * @param $needleValue
     * @param $newValue
     * @return void
     */
    private static function replaceKeyRecursive(array &$array, $needleKey, $needleValue, $newValue): void
    {
        foreach ($array as $key => &$value) {
            if (str_contains($key, $needleKey) && $value == $needleValue) {
                unset($array[$key]);
                if (isset($array['ID'])) {
                    if (isset($array['LOGIC']) && $array['LOGIC'] == 'OR') {
                        if (is_array($array['ID'])) {
                            $array['ID'] = array_merge($array['ID'], $newValue);
                        } else {
                            $array['ID'] = array_merge([$array['ID']], $newValue);
                        }
                    } else {
                        if (is_array($array['ID'])) {
                            $array['ID'] = array_intersect($array['ID'], $newValue);
                        } else {
                            $array['ID'] = array_intersect([$array['ID']], $newValue);
                        }
                        if (empty($array['ID'])) {
                            $array['ID'] = false;
                        }
                    }
                } else {
                    $array['ID'] = $newValue;
                }
            }
            elseif (is_array($value)) {
                self::replaceKeyRecursive($value, $needleKey, $needleValue, $newValue);
            }
        }

        // Переиндексируем массив для сохранения порядка элементов
        $array = array_merge($array, []);
    }

    /**
     * Проверяет корректность параметра "LOGIC" в фильтре.
     *
     * @param array $filter
     * @throws RestException
     */
    private static function checkLogicParameter(array &$filter): void
    {
        foreach ($filter as $key => &$value) {
            // Проверяем совпадение ключа
            if ($key === 'LOGIC') {
                if (is_string($value)) {
                    $value = strtoupper($value);
                    if ($value !== 'OR' && $value !== 'AND') {
                        throw new RestException(
                            'Параметр "LOGIC" может содержать только значение "OR" или "AND".',
                            'INVALID_LOGIC',
                            CRestServer::STATUS_WRONG_REQUEST
                        );
                    }
                } else {
                    throw new RestException(
                        'Параметр "LOGIC" может содержать только строку.',
                        'INVALID_LOGIC',
                        CRestServer::STATUS_WRONG_REQUEST
                    );
                }
            }

            // Рекурсивный обход вложенных массивов
            if (is_array($value)) {
                self::checkLogicParameter($value);
            }
        }
    }
}