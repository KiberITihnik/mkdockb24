<?php

namespace Lib\Crm\Deal;

use Bitrix\Crm\ActivityTable;
use Bitrix\Crm\DealTable;
use Bitrix\Crm\EventRelationsTable;
use Bitrix\Crm\Model\Dynamic\TypeTable;
use Bitrix\Crm\Relation\EntityRelationTable;
use Bitrix\Crm\Service\Container;
use Bitrix\Crm\StatusTable;
use Bitrix\Crm\Timeline\CommentEntry;
use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Application;
use Bitrix\Main\Diag\Debug;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Entity\Query\Join;
use Bitrix\Main\Entity\ReferenceField;
use Bitrix\Main\Loader;
use Bitrix\Main\ORM\Query\Result;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserFieldTable;
use Bitrix\Tasks\Integration\Forum\Task\Comment;
use Bitrix\Tasks\Control\Tag;
use Bitrix\Tasks\TaskTable;
use CFile;
use Lib\Handler;

class DealController
{
    /**
     * @var array|string[]
     */
    protected static array $needToUpdateFields = [
        "UF_CRM_GROUP_THEME",
        "UF_CRM_THEME_OBRASHCHENIYA",
        "UF_CRM_1615535331993",
        "UF_CRM_1615486334735",
        "UF_CRM_1615483178917",
        "UF_CRM_1614588720886",
        "UF_CRM_1614588736293",
        "COMMENTS",
        "UF_CRM_1616509023760"
    ];

    protected static array $excludedFields = [
        'UF_CRM_1616509023760',
        'UF_CRM_1615483178917',
        'UF_CRM_1614588720886',
        'UF_CRM_1614588736293'
    ];

    /**
     * @var array|string[]
     */
    protected static array $needToUpdateFieldsTypeFile = [
        "UF_CRM_1615486334735"
    ];

    protected static array $needToUpdateTaskFieldsBp = [
        'UF_CRM_1615483178917',
        "UF_CRM_THEME_OBRASHCHENIYA",
    ];

    /**
     * @var array
     */
    protected static array $oldData = [];

    /**
     * @param int $elementId
     * @return string
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private static function getElementName(int $elementId): string
    {
        if (empty($elementId)) {
            return "";
        }

        $element = ElementTable::getList([
            "filter" => ["=ID" => $elementId],
            "select" => ["NAME"]
        ])->fetch();

        return $element ? $element["NAME"] : "";
    }

    /**
     * @param $fields
     * @return bool
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    public static function OnBeforeUpdateActionHandler(&$fields)
    {
        if ($fields['MODIFY_BY_ID'] == 0 || $fields['MODIFY_BY_ID'] != CurrentUser::get()->getId()) return true;

        $id = (int)$fields["ID"];

        if ($id <= 0) {
            return true;
        }

        $container = Container::getInstance();
        $dealFactory = $container->getFactory(\CCrmOwnerType::Deal);
        $dealDefaultCategoryId = $dealFactory->getDefaultCategory()->getId();

        $elsDynamicType = TypeTable::getList([
            "filter" => ["=NAME" => "ELSSP"],
            "select" => ["ENTITY_TYPE_ID"]
        ])->fetch();

        $elsDataClass = $container->getFactory($elsDynamicType["ENTITY_TYPE_ID"])->getDataClass();

        self::$oldData[$id] = DealTable::getList([
            "filter" => [
                "=ID" => $id,
                "=CATEGORY_ID" => $dealDefaultCategoryId,
            ],
            "select" => [
                "UF_CRM_GROUP_THEME",
                "UF_CRM_THEME_OBRASHCHENIYA",
                "UF_CRM_1615535331993",
                "ID",
                "UF_CRM_1615483178917",
                "BEGINDATE",
                "SOURCE_ID",
                "UF_CRM_1614588720886",
                "UF_CRM_1614588736293",
                "CONTACT_ID",
                "COMMENTS",
                "CONTACT_EMAIL" => "CONTACT.EMAIL_WORK",
                "CONTACT_PHONE" => "CONTACT.PHONE_WORK",
                "UF_CRM_1616509023760",
                "COMPANY_FIO" => "COMPANY.UF_CRM_1614588230010",
                "ELS_ITEM_ID" => "RELATION.SRC_ENTITY_ID",
                "RELATION_ENTITY_TYPE_ID" => "RELATION.SRC_ENTITY_TYPE_ID",
                "DEAL_ENTITY_TYPE_ID" => "RELATION.DST_ENTITY_TYPE_ID",
                "ELS_TITLE" => "ELS.TITLE",
                "DATE_CREATE",
                "UF_CRM_1615486334735",
                "UF_CRM_1618320132521",
                "CONTACT_LAST_NAME" => "CONTACT.LAST_NAME",
                "CONTACT_NAME" => "CONTACT.NAME",
                "UF_CRM_1635254420",
                "UF_NUMBER_OF_METERING_DEVICES",
            ],
            "runtime" => [
                (new ReferenceField(
                    'RELATION',
                    EntityRelationTable::class,
                    Join::on('this.ID', 'ref.DST_ENTITY_ID'),
                )),
                (new ReferenceField(
                    'ELS',
                    $elsDataClass,
                    Join::on('this.ELS_ITEM_ID', 'ref.ID'),
                ))
            ]
        ])->fetch();

        return true;
    }

    /**
     * @param $fields
     * @return void
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     * @throws \CTaskAssertException
     */
    public static function OnAfterUpdateActionHandler($fields)
    {
        if ($fields['MODIFY_BY_ID'] == 0 || $fields['MODIFY_BY_ID'] != \Bitrix\Main\Engine\CurrentUser::get()->getId()) return;

        $id = (int)$fields["ID"];

        if (is_array(self::$oldData[$id])) {
            $oldFields = self::$oldData[$id];
            $request = Application::getInstance()->getContext()->getRequest();

            $changedFields = array_filter($oldFields, function ($value, $key) use ($fields, $request) {
                if (in_array($key, self::$excludedFields) && empty($value))
                    return false;

                return in_array(
                        $key,
                        self::$needToUpdateFields
                    ) && isset($fields[$key]) && ($fields[$key] != $value || (in_array(
                                $key,
                                self::$needToUpdateFieldsTypeFile
                            ) && !empty($request->getPost("{$key}_del"))));
            }, ARRAY_FILTER_USE_BOTH);

            if (!empty($changedFields)) {
                $oldFields = array_reduce(
                    array_keys($oldFields),
                    function ($carry, $key) use ($oldFields, $fields, $request) {
                        if (in_array($key, self::$needToUpdateFieldsTypeFile) && !empty(
                            $request->getPost(
                                "{$key}_del"
                            )
                            )) {
                            $newKey = "{$key}_del";
                            $carry[$newKey] = $oldFields[$key];
                        } elseif (in_array(
                                $key,
                                self::$needToUpdateFields
                            ) && isset($fields[$key]) && ($fields[$key] !== $oldFields[$key])) {
                            $carry[$key] = $fields[$key];
                        } else {
                            $carry[$key] = $oldFields[$key];
                        }
                        return $carry;
                    },
                    []
                );

                self::updateRelatedTask($oldFields, $changedFields);
            }

            unset(self::$oldData[$id]);
        }
    }

    /**
     * @param array $dealFields
     * @return void
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     * @throws \CTaskAssertException
     * @throws \Exception
     */
    private static function updateRelatedTask(array $dealFields, array $changedFields)
    {
        $dealId = $dealFields["ID"];
        $filterDealId = strpos($dealId, "D_") !== false ? $dealId : "D_$dealId";

        $taskData = TaskTable::getList([
            "order" => ["ID" => "DESC"],
            "filter" => ["=UF_CRM_TASK" => $filterDealId, 'STATUS' =>\Bitrix\Tasks\Internals\Task\Status::PENDING],
            "select" => ["ID", "CREATED_BY"],
            "limit" => 1
        ])->fetch();

        if (empty($taskData)) {
            return;
        }

        $bpFieldsChanged = false;
        foreach (self::$needToUpdateTaskFieldsBp as $field) {
            if (isset($changedFields[$field])) {
                $bpFieldsChanged = true;
                break;
            }
        }
        if ($bpFieldsChanged) {
            $workflowTemplateId = \CBPWorkflowTemplateLoader::GetList(['SORT' => 'DESC'], [
                'ENTITY' => 'CCrmDocumentDeal',
                'NAME' => 'Обращение. Автоматизация обращений',
            ], false, false, ["ID"])->Fetch()["ID"];

            if($workflowTemplateId){
                Loader::includeModule('im');
                //$taskItemController = (new \CTaskItem($taskData["ID"], CurrentUser::get()->getId()));
                // Был возврат исключения из-за отсутствия прав, добавляем права принудительно
                $taskItemController = (new \CTaskItem($taskData["ID"], 1));
                (new Tag(1))->set($taskData["ID"], array_unique(array_merge($taskItemController->getTags(), ['Закрывать обращение нельзя'])));

                $chatData = \Bitrix\Im\Model\ChatTable::getList(Array(
                    'select' => ['ID'],
                    'filter' => [
                        '=ENTITY_TYPE' => 'TASKS_TASK',
                        '=ENTITY_ID' => $taskData["ID"],
                    ]
                ))->fetch();
                if($chatData['ID']){
                    \CIMMessenger::Add(array(
                        "MESSAGE" => "Задача была закрыта в связи с некорректным созданием! Создана новая задача по данному обращению",
                        "TO_CHAT_ID" => $chatData['ID'],
                    ));
                }

                $taskItemController->update([
                    'STATUS' => \Bitrix\Tasks\Internals\Task\Status::COMPLETED,
                ]);

                \CBPDocument::startWorkflow(
                    $workflowTemplateId,
                    ['crm', 'CCrmDocumentDeal', 'DEAL_' . $dealId],
                    [],
                    $arrErrors
                );
            }
        }else{
            $specialKod = $dealFields['UF_CRM_1615483178917'] == 'Поверка ПУ ХВС / ГВС';
            try {
                $taskItemController = (new \CTaskItem($taskData["ID"], CurrentUser::get()->getId()));
            } catch (\Exception) {
                return;
            }
            $groupThemeName = $specialKod ? $dealFields['UF_CRM_1614588736293'] : self::getElementName($dealFields["UF_CRM_GROUP_THEME"]);
            $appealThemeName = $specialKod ? $dealFields['UF_CRM_1616509023760'] : self::getElementName($dealFields["UF_CRM_THEME_OBRASHCHENIYA"]);
            $taskDesc = $dealFields["UF_CRM_1615535331993"];
            $taskNameTemplate = "$groupThemeName | $appealThemeName | $taskDesc";
            $iblockPrincipalId = self::getIblockIdByCode("Principals");
            //$iblockRoutesThemeId = self::getIblockIdByCode("routes_themes_аpplications");
            $serviceCode = $dealFields["UF_CRM_1615483178917"];

            if($specialKod){
                $taskDesc = self::getTaskDetailsForSpecial($dealFields);
            } elseif ($iblockPrincipalId && /*$iblockRoutesThemeId &&*/ !empty($serviceCode)) {
                $principalElementCount = \CIBlockElement::GetList([],
                    ["IBLOCK_ID" => $iblockPrincipalId, "PROPERTY_KODUSLUGI" => $serviceCode],
                    [],
                    false,
                    ["ID"]);

                if ($principalElementCount > 0) {
                    $taskDesc = self::getTaskDetailsForPrincipal($dealFields);
                }
            }

            $updateData = [
                "TITLE" => $taskNameTemplate,
                "DESCRIPTION" =>  $taskDesc,
            ];
            if (!empty($dealFields["UF_CRM_1615486334735"])) {
                Loader::includeModule("disk");
                $storage = \Bitrix\Disk\Driver::getInstance()->getStorageByUserId(CurrentUser::get()->getId());
                $folder = $storage->getFolderForUploadedFiles();
                $taskNewFiles = array_map(function ($fileId) use ($folder) {
                    $arFile = CFile::MakeFileArray($fileId);
                    $file = $folder->uploadFile($arFile, [
                        'NAME' => $arFile["name"],
                        'CREATED_BY' => CurrentUser::get()->getId()
                    ], [], true);
                    $newFileId = $file->getId();

                    return "n{$newFileId}";
                }, $dealFields["UF_CRM_1615486334735"]);
                $updateData["UF_TASK_WEBDAV_FILES"] = $taskNewFiles;
            } elseif (!empty($dealFields["UF_CRM_1615486334735_del"])) {
                $updateData["UF_TASK_WEBDAV_FILES"] = [];
            }
            $taskItemController->update($updateData);
        }
        /*
        if (!isset($routesThemeElement)) {
            $serviceCodeEnumId = self::getServiceCodeEnumId($iblockRoutesThemeId, $serviceCode);

            if (!empty($serviceCodeEnumId)) {
                $routesThemeElement = self::getRoutesThemeElement(
                    $iblockRoutesThemeId,
                    $serviceCodeEnumId,
                    $dealFields["UF_CRM_THEME_OBRASHCHENIYA"],
                    $dealFields["UF_CRM_GROUP_THEME"]
                );
            }
        }

        $responsible = $taskData["CREATED_BY"];

        if (!empty($routesThemeElement["PROPERTY_OTVETSTVENNYY_SOTRUDNIKI_VALUE"])) {
            $responsible = $routesThemeElement["PROPERTY_OTVETSTVENNYY_SOTRUDNIKI_VALUE"];
        }

        $deadLine = null;

        if (!empty($routesThemeElement["PROPERTY_KRAYNIY_SROK_V_ZADACHE_NE_INTERNET_PRIYEMNAYA_VALUE"])) {
            $createDate = self::formatDate($dealFields["DATE_CREATE"], "d.m.Y H:i:s");
            $deadLine = self::calculateDeadline(
                $createDate,
                $routesThemeElement["PROPERTY_KRAYNIY_SROK_V_ZADACHE_NE_INTERNET_PRIYEMNAYA_VALUE"]
            );
        }*/
    }

    /**
     * @param $iblockId
     * @param $value
     * @return mixed|string
     */
    private static function getServiceCodeEnumId($iblockId, $value)
    {
        $serviceCodeEnumId = \CIBlockPropertyEnum::GetList([], [
            "IBLOCK_ID" => $iblockId,
            "CODE" => "KOD_USLUGI",
            "VALUE" => $value
        ])->Fetch();

        return $serviceCodeEnumId ? $serviceCodeEnumId["ID"] : "";
    }

    /**
     * @param $iblockRoutesThemeId
     * @param $serviceCodeEnumId
     * @param $groupThemeName
     * @param $appealThemeName
     * @return array|false|null
     */
    private static function getRoutesThemeElement(
        $iblockRoutesThemeId,
        $serviceCodeEnumId,
        $groupThemeName,
        $appealThemeName
    ) {
        return \CIBlockElement::GetList([],
            [
                "IBLOCK_ID" => $iblockRoutesThemeId,
                "PROPERTY_KOD_USLUGI" => $serviceCodeEnumId,
                "PROPERTY_TEMA_OBRASHCHENIYA" => $groupThemeName,
                "PROPERTY_GRUPPA_TEM" => $appealThemeName
            ],
            false,
            false,
            [
                "ID",
                "PROPERTY_OTVETSTVENNYY_SOTRUDNIKI",
                "PROPERTY_KRAYNIY_SROK_V_ZADACHE_NE_INTERNET_PRIYEMNAYA",
                "PROPERTY_THEME_NEW_DESCRIPTION"
            ]
        )->Fetch();
    }

    /**
     * @param $startDate
     * @param $deadlineString
     * @return string|null
     * @throws \Exception
     */
    private static function calculateDeadline($startDate, $deadlineString)
    {
        if (!$deadlineString) {
            return null;
        }

        preg_match('/(\d+)\s*(рабочих|календарных)\s*дней/', $deadlineString, $matches);

        if (!$matches) {
            return null;
        }

        $days = (int)$matches[1];
        $isWorkingDays = strpos($matches[2], 'рабочих') !== false;

        if ($isWorkingDays) {
            return Handler::addInDateBusinessDays($startDate, $days);
        } else {
            return self::addCalendarDays($startDate, $days);
        }
    }

    /**
     * @param $date
     * @param $days
     * @return string
     * @throws \Exception
     */
    private static function addCalendarDays($date, $days)
    {
        $dateObj = new \DateTime($date);
        $dateObj->modify("+$days days");
        return $dateObj->format("d.m.Y H:i:s");
    }

    /**
     * @param array $dealFields
     * @return string
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private static function getTaskDetailsForPrincipal(array $dealFields): string
    {
        return
            "Дата обращения: " . self::formatDate($dealFields["BEGINDATE"]) . "
Номер обращения: " . $dealFields["ID"] . "
Группа тем: " . self::getElementName($dealFields["UF_CRM_GROUP_THEME"]) . "
Тема обращения: " . self::getElementName($dealFields["UF_CRM_THEME_OBRASHCHENIYA"]) . "
Канал связи: " . self::getSourceName($dealFields["SOURCE_ID"]) . "
Лицевой счет / договор: " . $dealFields["UF_CRM_1614588720886"] . "
Адрес: " . $dealFields["UF_CRM_1614588736293"] . "
Описание задачи для БэкОфиса: " . $dealFields["UF_CRM_1615535331993"] . "
Контакт: " . $dealFields["CONTACT_EMAIL"] . ", " . $dealFields["CONTACT_PHONE"] . "
Комментарий: " . $dealFields["COMMENTS"];
    }

    private static function getTaskDetailsForSpecial(array $dealFields): string
    {
        return
            "Дата обращения: " . self::formatDate($dealFields["BEGINDATE"]) . "
Номер обращения: " . $dealFields["ID"] . "
Номер обращения из интернет-приемной: ". $dealFields['UF_CRM_1618320132521']. "
Группа тем: " . self::getElementName($dealFields["UF_CRM_GROUP_THEME"]) . "
Тема обращения: " . self::getElementName($dealFields["UF_CRM_THEME_OBRASHCHENIYA"]) . "
Канал связи: " . self::getSourceName($dealFields["SOURCE_ID"]) . "
Адрес: " . $dealFields["UF_CRM_1614588736293"] . "
Описание задачи для БэкОфиса: " . $dealFields["UF_CRM_1615535331993"] . "
Название контакта: ".$dealFields['CONTACT_LAST_NAME']." " .$dealFields['CONTACT_NAME'] ."
Телефон клиента: " . $dealFields["UF_CRM_1616509023760"] . "
Email клиента: " . $dealFields["CONTACT_EMAIL"] . "
E-mail клиента (с ИП): " . $dealFields['UF_CRM_1635254420']. "
Количество ПУ для поверки: " . $dealFields['UF_NUMBER_OF_METERING_DEVICES'];
    }

    /**
     * @param array $dealFields
     * @param $groupThemeName
     * @param $appealThemeName
     * @param $elsText
     * @return string
     */
    private static function generateRoutesThemeTaskDescription(
        array $dealFields,
        $groupThemeName,
        $appealThemeName,
        $elsText
    ): string {
        return
            "Дата обращения: " . self::formatDate($dealFields["BEGINDATE"]) . "
Номер обращения: " . $dealFields["ID"] . "
Группа тем: " . $groupThemeName . "
Тема обращения: " . $appealThemeName . "
Канал связи: " . self::getSourceName($dealFields["SOURCE_ID"]) . "
Лицевой счет / договор: " . $dealFields["UF_CRM_1614588720886"] . "
Адрес: " . $dealFields["UF_CRM_1614588736293"] . "
Описание задачи для БэкОфиса: " . $dealFields["UF_CRM_1615535331993"] . "
Контакт: " . $dealFields["UF_CRM_1616509023760"] . "
Комментарий: " . $dealFields["COMMENTS"] . "
ФИО: " . $dealFields["COMPANY_FIO"] . "
Контакт: " . $dealFields["CONTACT_EMAIL"] . ", " . $dealFields["CONTACT_PHONE"] . "
Номер единого лицевого счета: " . $elsText;
    }

    /**
     * @param $date
     * @return mixed|string
     */
    private static function formatDate($date, $format = "d.m.Y")
    {
        return ($date instanceof \Bitrix\Main\Type\Date) ? $date->format($format) : $date;
    }

    /**
     * @param $sourceId
     * @return string
     */
    public static function getSourceName($sourceId): string
    {
        $source = StatusTable::getList([
            "filter" => ["=STATUS_ID" => $sourceId, "=ENTITY_ID" => "SOURCE"],
            "select" => ["NAME"]
        ])->fetch();

        return $source ? $source["NAME"] : "";
    }

    /**
     * @param $code
     * @return null
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private static function getIblockIdByCode($code)
    {
        $iblock = IblockTable::getList([
            "filter" => ["=CODE" => $code],
            "select" => ["ID"]
        ])->fetch();

        return $iblock ? $iblock["ID"] : null;
    }

    /**
     * @param $accountNumber
     * @return array
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\LoaderException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    public static function getDealsForSelectorByAccountNumber($accountNumber = null, $currentDealId = false): array
    {
        if (!Loader::includeModule('crm') || !Loader::includeModule('iblock') || empty($accountNumber)) {
            return [];
        }

        $filter = ['=UF_CRM_1614588720886' => $accountNumber, "!=CLOSED" => "Y"];

        if (is_numeric($currentDealId)) {
            $filter["!ID"]  = $currentDealId;
        }

        $select = ['ID', 'TITLE', 'UF_CRM_1614588720886', 'UF_CRM_THEME_OBRASHCHENIYA', "DATE_CREATE"];

        $dealList = DealTable::getList([
            "order" => ["ID" => "DESC"],
            'filter' => $filter,
            'select' => $select,
            'cache' => [
                'ttl' => 300,
                'cache_joins' => true,
            ]
        ]);

        return self::formatDeals($dealList);
    }

    /**
     * Format deals.
     *
     * @param \Bitrix\Main\ORM\Query\Result $dealList The deal list.
     *
     * @return array The formatted deals.
     */
    private static function formatDeals(Result $dealList): array
    {
        $formattedDeals = [];
        $entityId = strtolower(\CCrmOwnerType::DealName);

        while ($dealData = $dealList->fetch()) {
            $themeName = self::getThemeNameById($dealData['UF_CRM_THEME_OBRASHCHENIYA']);

            $formattedDeal = [
                'id' => $dealData['ID'],
                'entityId' => $entityId,
                'title' => 'Обращение №' . $dealData['ID'] . ': ' . $themeName,
                'subtitle' => "Лицевой счет: " . $dealData['UF_CRM_1614588720886'],
                'linkTitle' => 'Подробнее',
                'avatar' => '',
                'link' => '/crm/deal/details/' . $dealData['ID'] . '/',
                'contextSort' => time(),
                'tabs' => $entityId,
                "supertitle" => ($dealData["DATE_CREATE"] instanceof DateTime) ? $dealData["DATE_CREATE"]->format(
                    "d.m.Y"
                ) : $dealData["DATE_CREATE"],
            ];

            $formattedDeals[] = $formattedDeal;
        }

        return $formattedDeals;
    }

    /**
     * @param int $themeId
     * @return string
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private static function getThemeNameById($themeId): string
    {
        $themeName = '';

        if (!empty($themeId)) {
            $element = ElementTable::getList([
                "filter" => [
                    "=ID" => $themeId
                ],
                "select" => [
                    "NAME"
                ]
            ])->fetch();

            if (!empty($element)) {
                $themeName = $element['NAME'];
            }
        }

        return $themeName;
    }

    /**
     * @param array $dealIds
     * @param int $currentDealId
     * @return array
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\LoaderException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     * @throws \Exception
     */
    public static function closeDealsAndAddComment(array $dealIds, int $currentDealId): array
    {
        if (empty($dealIds)) {
            throw new \Exception("No deal IDs provided");
        }

        if (!Loader::includeModule('crm') || !Loader::includeModule("tasks")) {
            throw new \Exception("CRM or Tasks module is not loaded");
        }

        $currentDealData = DealTable::getList([
            'filter' => ['ID' => $currentDealId],
            'select' => ['TITLE']
        ])->fetch();

        if (!$currentDealData) {
            throw new \Exception("Main deal not found");
        }

        $errorMessages = [];

        $allDealsList = array_merge($dealIds, [$currentDealId]);

        $dealIdsForFilter = array_map(fn($item) => "D_$item", $allDealsList);

        $taskList = TaskTable::getList([
            "filter" => [
                "@UF_CRM_TASK" => $dealIdsForFilter,
                "!STATUS" => \CTasks::STATE_COMPLETED
            ],
            "select" => [
                "ID",
                "UF_CRM_TASK"
            ]
        ]);

        while ($taskData = $taskList->fetch()) {
            $taskDealList = array_map(function ($dealData) {
                return str_replace("D_", "", $dealData);
            }, $taskData["UF_CRM_TASK"]);

            $taskActivityList = ActivityTable::getList([
                "filter" => [
                    "=OWNER_TYPE_ID" => \CCrmOwnerType::Deal,
                    "@OWNER_ID" => $taskDealList,
                    "=PROVIDER_TYPE_ID" => "TASKS_TASK",
                    "=ASSOCIATED_ENTITY_ID" => $taskData["ID"]
                ],
                "select" => [
                    "ID"
                ]
            ]);

            while ($taskActivityData = $taskActivityList->fetch()) {
                ActivityTable::update($taskActivityData["ID"], ["RESPONSIBLE_ID" => CurrentUser::get()->getId()]);
            }
        }

        $dealController = (new \CCrmDeal(false));
        $dealList = DealTable::getList([
            "filter" => [
                "@ID" => $allDealsList
            ],
            "select" => [
                "CATEGORY_ID",
                "ID"
            ]
        ]);

        $currentDealUrl = "/crm/deal/details/$currentDealId/";
        $currentDealtitle = $currentDealData["TITLE"];
        $commentText = "Обращение закрыто на основании обращения [URL=$currentDealUrl] $currentDealtitle [/URL]";

        while ($dealData = $dealList->fetch()) {
            $dealId = $dealData['ID'];
            $updateData = [
                "STAGE_ID" => ($dealData["CATEGORY_ID"] ? "C" . $dealData["CATEGORY_ID"] . ":" : "") . "WON"
            ];

            $updateResult = $dealController->Update($dealData["ID"], $updateData);

            if (!$updateResult) {
                $errorMessages[] = "Error updating deal $dealId: " . $dealController->LAST_ERROR;
                continue;
            }

            $commentResult = CommentEntry::create(
                [
                    'TEXT' => $commentText,
                    'SETTINGS' => [],
                    'AUTHOR_ID' => CurrentUser::get()->getId(),
                    'BINDINGS' => [['ENTITY_TYPE_ID' => \CCrmOwnerType::Deal, 'ENTITY_ID' => $dealData["ID"]]]
                ]
            );

            if (!$commentResult) {
                $errorMessages[] = "Error adding comment to deal $dealId";
            }
        }

        return $errorMessages;
    }

    /**
     * @param $dealId
     * @return null
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\LoaderException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     * @throws \Exception
     */
    public static function getDealAccountValue($dealId)
    {
        if (empty($dealId)) {
            throw new \Exception("No deal ID provided");
        }

        if (!Loader::includeModule('crm')) {
            throw new \Exception("CRM module is not loaded");
        }

        $dealList = DealTable::getList([
            'filter' => [
                "=ID" => $dealId
            ],
            'select' => [
                "UF_CRM_1614588720886"
            ],
        ]);

        if ($dealData = $dealList->fetch()) {
            return $dealData["UF_CRM_1614588720886"];
        }

        return null;
    }

    /**
     * @param $dealId
     * @return string|null
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\LoaderException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    public static function getDealCreatedDate($dealId = null): ?string
    {
        if (empty($dealId)) {
            $request = \Bitrix\Main\Application::getInstance()->getContext()->getRequest()->getValues();
            $dealId = $request['data']['dealId'] ?? null;

            if (empty($dealId)) {
                throw new \Exception("No deal ID provided");
            }
        }

        if (!Loader::includeModule('crm')) {
            throw new \Exception("CRM module is not loaded");
        }

        $dealList = DealTable::getList([
            'filter' => [
                "=ID" => $dealId
            ],
            'select' => [
                "DATE_CREATE"
            ],
        ]);

        if ($dealData = $dealList->fetch()) {
            return ($dealData["DATE_CREATE"] instanceof DateTime) ? $dealData["DATE_CREATE"]->format(
                "d.m.Y"
            ) : $dealData["DATE_CREATE"];
        }

        return null;
    }
}