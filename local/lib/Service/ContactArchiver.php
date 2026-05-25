<?php

namespace Local\Service;

use Bitrix\Crm\CompanyTable;
use Bitrix\Crm\ContactTable;
use Bitrix\Crm\DealTable;
use Bitrix\Crm\EventRelationsTable;
use Bitrix\Crm\EventTable;
use Bitrix\Crm\Item;
use Bitrix\Crm\Service\Container;
use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Loader;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\SystemException;
use CCrmOwnerType;
use Exception;

class ContactArchiver
{
    /** @var string Код поля "Тип лицевого счета" */
    private const ACCOUNT_TYPE_FIELD = 'UF_CRM_1614584657198';
    /** @var string Путь до директории лога */
    private const LOG_DIRECTORY_PATH = '/home/bitrix/www/local/log/contacts_to_archive/';
    /** @var string[] Список модулей, необходимых для работы. */
    private const REQUIRED_MODULES = ['crm', 'highloadblock'];
    private static mixed $oldDataFile, $oldFmDataFile, $logFile;
    private static DataManager|string $verifyNumberPhoneDataClass;
    private static Item|null $contactItem;

    /**
     * @param int $startId
     * @param int $endId
     * @param int $part
     * @return void
     * @throws Exception
     */
    public static function start(int $startId, int $endId, int $part): void
    {
        self::initialize($part);

        fwrite(self::$logFile, 'Часть №' . $part . '. Будут обработаны контакты с ' . $startId . ' по ' . $endId . '.' . PHP_EOL);

        self::checkModules();

        fwrite(self::$oldDataFile, 'CONTACT_ID;COMPANY_IDS;ASSIGNED_BY_ID;OPENED' . PHP_EOL);
        fwrite(self::$oldFmDataFile, 'ID;CONTACT_ID;TYPE;VALUE_TYPE;VALUE;VALUE_EXTRA' . PHP_EOL);

        self::handleContacts($startId, $endId);

        self::deInitialize();
    }

    /**
     * @param int $part
     * @return void
     * @throws Exception
     */
    private static function initialize(int $part): void
    {
        if (!self::checkLogDir($part)) self::createLogDir($part);

        // Открываем файлы в режиме добавления (a) — данные будут дописываться в конец файла
        self::$oldDataFile = fopen(self::LOG_DIRECTORY_PATH . 'part_' . $part . '/old_data.csv', 'a');
        self::$oldFmDataFile = fopen(self::LOG_DIRECTORY_PATH . 'part_' . $part . '/old_fm_data.csv', 'a');
        self::$logFile = fopen(self::LOG_DIRECTORY_PATH . 'part_' . $part . '/execution.log', 'a');

        // Блокируем файлы для эксклюзивного доступа (LOCK_EX), чтобы предотвратить конфликты при одновременной записи
        if (
            !flock(self::$oldDataFile, LOCK_EX)
            ||
            !flock(self::$oldFmDataFile, LOCK_EX)
            ||
            !flock(self::$logFile, LOCK_EX)
        )
            throw new Exception('Не удалось получить блокировку файла');

        $arrHLBlock = HighloadBlockTable::getById(5)->fetch();
        $objEntity = HighloadBlockTable::compileEntity($arrHLBlock);
        unset($arrHLBlock);
        self::$verifyNumberPhoneDataClass = $objEntity->getDataClass();
        unset($objEntity);
    }

    /**
     * @param int $part
     * @return bool
     */
    private static function checkLogDir(int $part): bool
    {
        // Проверка существования директории
        if (!file_exists(self::LOG_DIRECTORY_PATH . 'part_' . $part . '/')) {
            return false;
        } else {
            return true;
        }
    }

    /**
     * @param int $part
     * @return void
     * @throws Exception
     */
    private static function createLogDir(int $part): void
    {
        // Создание директории с правами 0755 и рекурсивным созданием родительских директорий
        if (!mkdir(self::LOG_DIRECTORY_PATH . 'part_' . $part . '/', 0755, true)) {
            throw new Exception('Ошибка при создании директории: ' . error_get_last()['message']);
        }
    }

    /**
     * @return void
     * @throws Exception
     */
    private static function checkModules(): void
    {
        foreach (self::REQUIRED_MODULES as $module) Loader::requireModule($module);
    }

    /**
     * @param int $startId
     * @param int $endId
     * @return void
     * @throws Exception
     */
    private static function handleContacts(int $startId, int $endId): void
    {
        $contactFactory = Container::getInstance()->getFactory(CCrmOwnerType::Contact);

        $resContacts = ContactTable::getList(
            [
                'filter' => [
                    '>=ID' => $startId,
                    '<=ID' => $endId,
                    [
                        'LOGIC' => 'OR',
                        ['!ASSIGNED_BY_ID' => 1],
                        ['=ASSIGNED_BY_ID' => null]
                    ],
                    '!OPENED' => 'N'
                ],
                'select' => ['ID'],
                'order' => ['ID' => 'ASC']
            ]
        )->fetchAll();

        foreach ($resContacts as $arrContact) {
            fwrite(self::$logFile, date('d.m.Y H:i:s') . '  |  ----- ID:' . $arrContact['ID'] . ' -----' . PHP_EOL);
            self::$contactItem = $contactFactory->getItem($arrContact['ID'], ['ID', 'COMPANY_IDS', 'OPENED', 'ASSIGNED_BY_ID', 'FM']);

            /** @var int[] $arrCompanyIds */
            $arrCompanyIds = self::$contactItem->getCompanyIds();

            if (self::isUlObject($arrCompanyIds)) continue;

            self::checkVerification($arrCompanyIds);

            unset($arrCompanyIds);

            $updateOperation = $contactFactory->getUpdateOperation(self::$contactItem)
                ->disableCheckAccess()
                ->disableFieldProcession()
                ->disableAutomation()
                ->disableBizProc();
            $updateResult = $updateOperation->launch();
            unset($updateOperation);

            if ($updateResult->isSuccess()) {
                fwrite(self::$logFile, date('d.m.Y H:i:s') . '  |  Контакт успешно обновлён' . PHP_EOL);
            } else {
                throw new Exception(print_r($updateResult->getErrorMessages(), true));
            }
            unset($updateResult);

            fwrite(self::$logFile, date('d.m.Y H:i:s') . '  |  ----- ID:' . self::$contactItem->getId() . ' -----' . PHP_EOL . PHP_EOL);
            self::$contactItem = null;
        }
    }

    /**
     * @param array $arrCompanyIds
     * @return bool
     * @throws Exception
     */
    private static function isUlObject(array $arrCompanyIds): bool
    {
        if (empty($arrCompanyIds)) return false;

        $companyList = CompanyTable::getList(
            [
                'select' => [
                    self::ACCOUNT_TYPE_FIELD,
                    'ID'
                ],
                'filter' => [
                    '@ID' => $arrCompanyIds
                ]
            ]
        )->fetchAll();

        foreach ($companyList as $company) {

            fwrite(self::$logFile, date('d.m.Y H:i:s') . '  |  Клиент связан с объектом: ' . $company['ID'] . PHP_EOL);

            $accountType = $company[self::ACCOUNT_TYPE_FIELD];

            if ($accountType == 125) {
                fwrite(self::$logFile, date('d.m.Y H:i:s') . '  |  У клиента есть связь с объектом ЮЛ [' . $company['ID'] . '], клиент будет пропущен' . PHP_EOL);
                fwrite(self::$logFile, date('d.m.Y H:i:s') . '  |  ----- ID:' . self::$contactItem->getId() . ' -----' . PHP_EOL . PHP_EOL);
                return true; // Ничего не делаем с клиентом, который связан с объектом ЮЛ
            }
        }

        unset($companyList, $company, $accountType);
        return false;
    }

    /**
     * @param array $arrCompanyIds
     * @return void
     * @throws Exception
     */
    private static function checkVerification(array $arrCompanyIds): void
    {
        $deleteNotVerified = false;
        $strOldFmData = '';

        $arrVerificationData = self::$verifyNumberPhoneDataClass::getList([
            'filter' => [
                '=UF_CONTACT_ID' => self::$contactItem->getId(),
                '=UF_VERIFY' => true
            ],
            'order' => ['ID' => 'ASC'],
        ])->fetchAll();

        $objFmCollection = self::$contactItem->getFm(); // Сохраняем текущую коллекцию мультиполей
        $deletedValues = '';
        if (!empty($arrVerificationData)) { // Если в таблице верификации, есть какая-то информация по данному клиенту
            foreach ($objFmCollection->getAll() as $fieldMulti) { // Перебираем значения мультиполей клиента
                $isVerified = false;
                $strOldFmData .= $fieldMulti->getId() . ';' . self::$contactItem->getId() . ';' . $fieldMulti->getTypeId() . ';' . $fieldMulti->getValueType() . ';' . $fieldMulti->getValue() . ';' . $fieldMulti->getValueExtra()?->getCountryCode() . PHP_EOL;

                foreach ($arrVerificationData as $arrVerification) { // Перебираем значения таблицы верификации
                    if ($fieldMulti->getTypeId() == $arrVerification['UF_TYPE'] && $fieldMulti->getValue() == $arrVerification['UF_VALUE']) { // Если контакт найден в таблице верификации
                        if ($arrVerification['UF_VERIFY']) { // Если контакт верифицирован
                            $deleteNotVerified = true; // Отмечаем, что нужно удалить не верифицированные контакты
                            $isVerified = true; // Отмечаем, что контакт верифицирован
                        }
                    }
                }

                if ($isVerified) { // Если контакт верифицирован
                    fwrite(self::$logFile, date('d.m.Y H:i:s') . '  |  Контакт верифицирован: ' . $fieldMulti->getValue() . PHP_EOL);
                } else { // Если контакт НЕ верифицирован
                    $deletedValues .= empty($deletedValues) ? $fieldMulti->getValue() : ', ' . $fieldMulti->getValue(); // Записываем какие значения собираемся удалить
                    fwrite(self::$logFile, date('d.m.Y H:i:s') . '  |  Контакт НЕ верифицирован: ' . $fieldMulti->getValue() . PHP_EOL);
                    $objFmCollection->remove($fieldMulti); // Удаляем из текущей коллекции
                }
            }
        }
        unset($arrVerificationData);

        if ($deleteNotVerified) { // Если нужно удалить не верифицированные контакты из карточки клиента
            fwrite(self::$logFile, date('d.m.Y H:i:s') . '  |  У клиента был найден верифицированный контакт, все не верифицированные контакты будут удалены: ' . $deletedValues . PHP_EOL);
            fwrite(self::$oldFmDataFile, $strOldFmData); // Сохраняем старые значения в файл
            self::$contactItem->setFm($objFmCollection); // Записываем очищенные контакты в карточку клиента

            if (count($arrCompanyIds) > 1) {
                fwrite(self::$logFile, date('d.m.Y H:i:s') . '  |  У клиента найдено больше одной связи с объектом' . PHP_EOL);
                try {
                    $lastRelatedCompanyId = self::getLastRelatedCompanyId($arrCompanyIds);
                    fwrite(self::$logFile, date('d.m.Y H:i:s') . '  |  Последний связанный объект: ' . $lastRelatedCompanyId . '. Все остальные объекты будут отвязаны.' . PHP_EOL);
                    // Записываем старую информацию. На всякий случай...
                    self::archiveOldData($arrCompanyIds);
                    self::$contactItem->setCompanyIds([$lastRelatedCompanyId]);
                } catch (Exception $e) {
                    fwrite(self::$logFile, date('d.m.Y H:i:s') . '  |  ' . $e->getMessage());
                }
            }
        } else { // Архивируем клиента, т.к. у него нет ни одного верифицированного контакта.
            fwrite(self::$logFile, date('d.m.Y H:i:s') . '  |  У клиента не найден ни один верифицированный контакт, клиент будет архивирован' . PHP_EOL);
            // Записываем старую информацию. На всякий случай...
            self::archiveOldData($arrCompanyIds);

            /** @method Item setCompanyIds(array $companyIds) */
            self::$contactItem->setCompanyIds([]);
            self::$contactItem->setAssignedById(1);
            self::$contactItem->setOpened(false);
        }
    }

    /**
     * @param array $arrCompanyIds
     * @return void
     */
    private static function archiveOldData(array $arrCompanyIds): void
    {
        $strCompanyIds = '';
        foreach ($arrCompanyIds as $companyId) {
            if ($strCompanyIds === '') {
                $strCompanyIds .= $companyId;
            } else {
                $strCompanyIds .= ',' . $companyId;
            }
        }
        fwrite(self::$oldDataFile, self::$contactItem->getId() . ';' . $strCompanyIds . ';' . self::$contactItem->getAssignedById() . ';' . self::$contactItem->getOpened() . PHP_EOL);
    }

    /**
     * @param array $arrCompanyIds
     * @return int|false
     * @throws Exception
     */
    private static function getLastRelatedCompanyId(array $arrCompanyIds): int|false
    {
        if (empty($arrCompanyIds)) return false;

        $resEvents = EventRelationsTable::getList(
            [
                'order' => ['ID' => 'DESC'],
                'filter' => [
                    '=ENTITY_ID' => self::$contactItem->getId(),
                    '=ENTITY_TYPE' => 'CONTACT',
                    '=EVENT_BY.EVENT_TYPE' => 7
                ],
                'select' => ['ID', 'EVENT_ID', 'EVENT_BY.EVENT_TEXT_1', 'EVENT_BY.EVENT_TEXT_2']
            ]
        )->fetchAll();

        $events = [];
        foreach ($resEvents as $resEvent) {
            $events[] = [
                'ID' => (int)$resEvent['ID'],
                'EVENT_ID' => (int)$resEvent['EVENT_ID'],
                'CRM_EVENT_RELATIONS_EVENT_BY_EVENT_TEXT_1' => '',
                'CRM_EVENT_RELATIONS_EVENT_BY_EVENT_TEXT_2' => ''
            ];
        }
        unset($resEvents);

        $boundItemsInfo = self::prepareBoundItemsInfo($events);

        $companyId = false;
        foreach ($boundItemsInfo as $boundItemInfo) {
            if (
                $boundItemInfo['ENTITY_TYPE_ID'] === 2
                && is_int($boundItemInfo['ENTITY_ID'])
                && $boundItemInfo['ENTITY_ID'] > 0
            ) {
                $companyId = DealTable::getRow(
                    [
                        'filter' => [
                            '=ID' => $boundItemInfo['ENTITY_ID']
                        ],
                        'select' => ['COMPANY_ID']
                    ]
                )['COMPANY_ID'];
                if (in_array($companyId, $arrCompanyIds)) break;
            }
        }

        if (empty($companyId)) throw new Exception(
            'Не удалось найти в истории изменений последнюю привязанную компанию.' . PHP_EOL
        );

        return $companyId;
    }

    /**
     * @param array $events
     * @return array
     * @throws Exception
     */
    public static function prepareBoundItemsInfo(array $events): array
    {
        $eventRelationIdToBoundItem = [];
        $allEventRelationIds = [];

        $eventIdsToFetch = [];
        foreach ($events as $singleEvent) {
            $eventRelationId = (int)($singleEvent['ID'] ?? 0);
            $allEventRelationIds[$eventRelationId] = $eventRelationId;

            $eventId = (int)($singleEvent['EVENT_ID'] ?? 0);
            $eventIdsToFetch[$eventId] = $eventId;
        }

        if (!empty($eventIdsToFetch)) {
            $eventsObjects = EventTable::query()
                ->setSelect(['ID', 'EVENT_RELATION.ID', 'EVENT_RELATION.ENTITY_TYPE', 'EVENT_RELATION.ENTITY_ID'])
                ->setOrder(['ID' => 'DESC'])
                ->whereIn('ID', $eventIdsToFetch)
                ->fetchCollection();

            foreach ($eventsObjects as $eventObject) {
                $relations = $eventObject->requireEventRelation()->getAll();
                if (count($relations) < 2) {
                    continue;
                }

                [$leftRelation, $rightRelation] = array_values($relations);

                if (
                    isset($allEventRelationIds[$leftRelation->getId()])
                    && !isset($eventRelationIdToBoundItem[$leftRelation->getId()])
                ) {
                    $eventRelationIdToBoundItem[$leftRelation->getId()] = [
                        CCrmOwnerType::ResolveID($rightRelation->requireEntityType()),
                        $rightRelation->requireEntityId(),
                    ];
                }

                if (
                    isset($allEventRelationIds[$rightRelation->getId()])
                    && !isset($eventRelationIdToBoundItem[$rightRelation->getId()])
                ) {
                    $eventRelationIdToBoundItem[$rightRelation->getId()] = [
                        CCrmOwnerType::ResolveID($leftRelation->requireEntityType()),
                        $leftRelation->requireEntityId(),
                    ];
                }
            }
            unset($eventsObjects);
        }

        $result = [];
        foreach ($eventRelationIdToBoundItem as $eventRelationId => [$boundEntityTypeId, $boundItemId]) {
            $result[$eventRelationId]['ENTITY_TYPE_ID'] = $boundEntityTypeId;
            $result[$eventRelationId]['ENTITY_ID'] = $boundItemId;
        }

        return $result;
    }

    /**
     * @return void
     */
    private static function deInitialize(): void
    {
        // Снимаем блокировку
        flock(self::$oldDataFile, LOCK_UN);
        flock(self::$oldFmDataFile, LOCK_UN);
        flock(self::$logFile, LOCK_UN);

        // Закрываем файлы
        fclose(self::$oldDataFile);
        fclose(self::$oldFmDataFile);
        fclose(self::$logFile);
    }
}