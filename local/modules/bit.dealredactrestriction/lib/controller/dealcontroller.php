<?php

namespace Bit\DealRedactRestriction\Controller;

use Bitrix\Crm\DealTable;
use CCrmOwnerType;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Bizproc\Workflow\Entity\WorkflowStateTable;
use CBPDocument;
use Bitrix\Main\UserTable;
use CCrmEvent;
use Bitrix\Main\Type\Date;
use CBPWorkflowTemplateLoader;
use Bitrix\Main\UserFieldTable;
use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\SectionTable;

class DealController
{

    const WORKFLOW_NAME = 'Обращение. Автоматизация обращений';

    /**
     * @var array
     */
    protected static array $oldData = [];

    /**
     * @return string
     */
    protected static function getEntityName(): string
    {
        return \CCrmOwnerType::DealName;
    }

    /**
     * @return string
     */
    protected static function getEntityTable(): string
    {
        return DealTable::class;
    }

    /**
     * @param $data
     * @return void
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    public static function onBeforeUpdateActionHandler(&$data): void
    {
        $id = (int)$data["ID"];

        if ($id <= 0 || $data["MODIFY_BY_ID"] != CurrentUser::get()->getId()) {
            return;
        }

        /** @var \Bitrix\Crm\DealTable $entityTable */
        /** @var \Bitrix\Crm\LeadTable $entityTable */

        $entityTable = static::getEntityTable();

        self::$oldData[$id] = $entityTable::getList([
            "filter" => ["=ID" => $id],
            "select" => ['*', "UF_*"],
        ])->fetch();
    }

    /**
     * @param $fields
     * @return void
     * @throws \Bitrix\Main\LoaderException
     */
    public static function onAfterUpdateActionHandler($fields): void
    {
        if ($fields['MODIFY_BY_ID'] == 0 || $fields['MODIFY_BY_ID'] != \Bitrix\Main\Engine\CurrentUser::get()->getId()) return;

        $id = (int)$fields["ID"];

        if (is_array(self::$oldData[$id])) {
            $oldFields = self::$oldData[$id];

            $changedFields = array_filter(
                $fields,
                function ($value, $key) use ($oldFields) {
                    if (!array_key_exists($key, $oldFields)) {
                        return false;
                    }

                    $oldValue = is_array($oldFields[$key]) ? $oldFields[$key] : trim($oldFields[$key]);
                    $newValue = is_array($value) ? $value : trim($value);

                    return $oldValue !== $newValue;
                },
                ARRAY_FILTER_USE_BOTH
            );

            if (!empty($changedFields)) {
                self::processChangedFields($changedFields, $id);
            }

            unset(self::$oldData[$id]);
        }

        if (ProcessController::isAllowedToRedact($id, true)) {
            self::startWorkflow($id);
        }
    }

    /**
     * @param int $id
     * @return void
     */
    protected static function startWorkflow(int $id): void
    {
        $workflowTemplateId = CBPWorkflowTemplateLoader::GetList(['SORT' => 'DESC'], [
            'ENTITY' => 'CCrmDocumentDeal',
            'NAME' => self::WORKFLOW_NAME,
        ], false, false, ["ID"])->Fetch()["ID"];

        $currentTime = new DateTime();
        $currentTimeConverted = clone $currentTime;
        $currentTimeConverted->add('-1 minute');

        $workflowState = WorkflowStateTable::getCount([
            "=STARTED_BY" => CurrentUser::get()->getId(),
            "=STATE" => "InProgress",
            "=WORKFLOW_TEMPLATE_ID" => $workflowTemplateId,
            "=DOCUMENT_ID" => "DEAL_$id",
            ">=STARTED" => $currentTimeConverted->toUserTime()->format("d.m.Y H:i:s"),
            "<=STARTED" => $currentTime->toUserTime()->format("d.m.Y H:i:s"),
        ]);

        if ($workflowState <= 0) {
            $documentId = ['crm', 'CCrmDocumentDeal', 'DEAL_' . $id];
            CBPDocument::StartWorkflow($workflowTemplateId, $documentId, [], $arErrorsTmp);
        }
    }

    /**
     * @param string $fieldCode
     * @return string
     */
    protected static function getFieldData($fieldCode): array|string
    {
        $arUserField = \Bitrix\Main\UserFieldTable::getList([
            'filter' => ['ENTITY_ID' => 'CRM_DEAL', '=FIELD_NAME' => $fieldCode],
            'select' => ['ID', 'USER_TYPE_ID'],
        ])->fetch();

        if (empty($arUserField)) {
            return [];
        }

        $arUserFieldName = \CAllUserTypeEntity::GetByID($arUserField['ID'])["EDIT_FORM_LABEL"]["ru"];

        return ["NAME" => $arUserFieldName, "TYPE" => $arUserField['USER_TYPE_ID']];
    }

    /**
     * @param $data
     * @param string $fieldCode
     * @param string|int $entityId
     * @return false|void
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    protected static function removeFromHistoryAction($data, string $fieldCode, string|int $entityId)
    {
        if (!($fieldData = self::getFieldDataOrFalse($fieldCode, $entityId))) {
            return false;
        }
        $eventName = "Удалено значение из поля " . $fieldData["NAME"];
        $eventText = "Убрано значение " . self::getFieldValueText($fieldData["TYPE"], $data);

        self::addEventToHistory($entityId, $eventName, $eventText);
    }

    /**
     * @param $dataBefore
     * @param string|int|array $dataAfter
     * @param string $fieldCode
     * @param string|int $entityId
     * @return false|void
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    protected static function updateToHistoryAction(
        $dataBefore,
        string|int|array $dataAfter,
        string $fieldCode,
        string|int $entityId
    ) {
        if (!($fieldData = self::getFieldDataOrFalse($fieldCode, $entityId))) {
            return false;
        }

        $eventName = "Обновлено значение поля " . $fieldData["NAME"];
        $eventText = "Значение изменено с " . (self::getFieldValueText(
            $fieldData["TYPE"],
            $dataBefore
        ) ?: "пустого значения") . " на " . self::getFieldValueText($fieldData["TYPE"], $dataAfter);

        self::addEventToHistory($entityId, $eventName, $eventText);
    }

    /**
     * @param string|int $entityId
     * @param string $eventName
     * @param string $eventText
     * @return void
     */
    protected static function addEventToHistory(string|int $entityId, string $eventName, string $eventText): void
    {
        $addData = [
            'ENTITY_TYPE' => self::getEntityName(),
            'ENTITY_ID' => $entityId,
            'EVENT_NAME' => $eventName,
            'EVENT_TEXT_1' => $eventText,
        ];

        (new CCrmEvent())->Add($addData);
    }

    /**
     * @param string $fieldCode
     * @param string|int $entityId
     * @return array|false|string
     */
    protected static function getFieldDataOrFalse(string $fieldCode, string|int $entityId): bool|array|string
    {
        if (!self::validateFieldAndEntity($fieldCode, $entityId)) {
            return false;
        }

        $fieldData = self::getFieldData($fieldCode);
        return empty($fieldData) ? false : $fieldData;
    }

    /**
     * @param string $fieldCode
     * @param string|int $entityId
     * @return bool
     */
    protected static function validateFieldAndEntity(string $fieldCode, string|int $entityId): bool
    {
        return !empty($fieldCode) && !empty($entityId);
    }


    /**
     * @param string $type
     * @param $data
     * @param string|null $fieldCode
     * @param $entityId
     * @return string
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    protected static function getFieldValueText(string $type, $data, string $fieldCode = null, $entityId = null): string
    {
        return match ($type) {
            'enumeration' => self::getEnumValueById($data),
            'boolean' => self::processBoolField($data),
            'employee' => self::processEmployeeField($data),
            'crm' => self::processCrmField($data, self::getAvailableCrmEntity($fieldCode, $entityId)),
            'iblock_element' => self::processIblockElemField($data),
            'iblock_section' => self::processIblockSectionField($data),
            'file' => self::processFileField($data),
            'date', 'datetime' => (string)self::processDateField($data),
            default => self::processDefaultField($data),
        };
    }

    /**
     * @param string $fieldCode
     * @param int $entityId
     * @return int|string|null
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    protected static function getAvailableCrmEntity(string $fieldCode, int $entityId): int|string|null
    {
        $crmSettings = self::getFieldDataByCode($fieldCode, $entityId, "SETTINGS");
        $availEntities = array_filter(
            $crmSettings,
            fn($entityValue, $entityKey) => $entityValue === "Y",
            ARRAY_FILTER_USE_BOTH
        );
        return (count($availEntities) == 1) ? array_key_first($availEntities) : null;
    }

    /**
     * @param $fileData
     * @return false|string
     */
    protected static function processFileField($fileData): bool|string
    {
        if (empty($fileData)) {
            return false;
        }

        $resultString = '';
        if (is_array($fileData)) {
            $resultData = [];
            foreach ($fileData as $fileId) {
                $filePath = \CFile::GetPath($fileId);
                if (!empty($filePath)) {
                    $resultData[] = $filePath;
                }
            }
            $resultString = implode(", ", $resultData);
        } else {
            $filePath = \CFile::GetPath($fileData);
            if (!empty($filePath)) {
                $resultString = $filePath;
            }
        }

        return $resultString;
    }

    /**
     * @param $elemId
     * @return false|mixed
     */
    protected static function processIblockElemField($elemId)
    {
        if (empty($elemId)) {
            return false;
        }

        return ElementTable::getList([
            "filter" => [
                "=ID" => $elemId,
            ],
            'select' => [
                'NAME',
            ],
        ])->fetch()['NAME'];
    }

    /**
     * @param $sectId
     * @return false|mixed
     */
    protected static function processIblockSectionField($sectId): mixed
    {
        if (empty($sectId)) {
            return false;
        }

        return SectionTable::getList([
            "filter" => [
                "=ID" => $sectId,
            ],
            'select' => [
                'NAME',
            ],
        ])->fetch()['NAME'];
    }

    /**
     * @param $date
     * @return mixed
     */
    protected static function processDateField($date): mixed
    {
        return ($date instanceof Date) ? $date->format("d.m.Y H:i:s") : $date;
    }

    /**
     * @param $fieldData
     * @return false|mixed|string
     */
    protected static function processDefaultField($fieldData): mixed
    {
        if (empty($fieldData)) {
            return false;
        }

        return is_array($fieldData) ? implode(", ", $fieldData) : $fieldData;
    }


    /**
     * @param $crmData
     * @param $availEntity
     * @return false|string
     */
    protected static function processCrmField($crmData, $availEntity = null): bool|string
    {
        if (empty($crmData) || ($availEntity !== null && !is_string($availEntity))) {
            return false;
        }

        $result = [];

        if (is_array($crmData)) {
            $entityInfo = [];
            foreach ($crmData as $crmEntityType => $crmEntityId) {
                $extractCrmEntityType = ($availEntity !== null) ? $availEntity : preg_replace(
                    "/[^a-zA-Z]/",
                    "",
                    $crmEntityType
                );
                $resolveEntityId = \CCrmOwnerType::ResolveID($extractCrmEntityType);
                $resolveEntityName = \CCrmOwnerType::GetDescription($resolveEntityId);
                $extractEntityId = preg_replace("/[^0-9]/", "", $crmEntityId);

                if (!isset($entityInfo[$resolveEntityId])) {
                    $entityInfo[$resolveEntityId] = [
                        'name' => $resolveEntityName,
                        'ids' => [$extractEntityId],
                    ];
                } else {
                    $entityInfo[$resolveEntityId]['ids'][] = $extractEntityId;
                }
            }

            foreach ($entityInfo as $info) {
                $result[] = $info['name'] . ' - ' . implode(', ', $info['ids']);
            }
        } else {
            $extractCrmEntityType = preg_replace("/[^a-zA-Z]/", "", $crmData);
            $resolveEntityId = \CCrmOwnerType::ResolveID($extractCrmEntityType);
            $resolveEntityName = \CCrmOwnerType::GetDescription($resolveEntityId);
            $extractEntityId = preg_replace("/[^0-9]/", "", $crmData);
            $result[] = $resolveEntityName . ' - ' . $extractEntityId;
        }

        return implode(PHP_EOL, $result);
    }

    /**
     * @param string $fieldCode
     * @param $entityId
     * @param $returnField
     * @return false|mixed|null
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    protected static function getFieldDataByCode(string $fieldCode, $entityId, $returnField)
    {
        $userTableFields = array_keys(UserFieldTable::getMap());
        if (!in_array($returnField, $userTableFields)) {
            return false;
        }
        $filter = ["FIELD_NAME" => $fieldCode, "ENTITY_ID" => $entityId];
        $select = ["FIELD_NAME", $returnField];
        $fieldResult = UserFieldTable::getList([
            "filter" => $filter,
            "select" => $select,
        ]);

        if ($fieldData = $fieldResult->fetch()) {
            return $fieldData[$returnField];
        }

        return null;
    }

    /**
     * @param $employees
     * @return false|string
     */
    protected static function processEmployeeField($employees)
    {
        if (empty($employees)) {
            return false;
        }

        if (!is_array($employees)) {
            $employees = [$employees];
        }

        $userList = UserTable::getList([
            "filter" => ["@ID" => $employees],
            "select" => ["NAME", "LAST_NAME"],
        ])->fetchAll();

        $result = array_map(fn($userData) => $userData["NAME"] . " " . $userData["LAST_NAME"], $userList);

        return implode(", ", $result);
    }

    /**
     * @param int $value
     * @return string|null
     */
    protected static function processBoolField($boolData): bool|string
    {
        return match ($boolData) {
            "0" => "Нет",
            default => "Да",
        };
    }

    /**
     * @param $valueId
     * @return false|string
     */
    protected static function getEnumValueById($valueId): bool|string
    {
        if (empty($valueId)) {
            return false;
        }

        $filter = ["ID" => $valueId];
        $enumResult = \CUserFieldEnum::GetList([], $filter);
        $enumDataListing = [];
        while ($enumData = $enumResult->Fetch()) {
            $enumDataListing[] = $enumData["VALUE"];
        }

        return implode(", ", $enumDataListing);
    }


    /**
     * @param array $changedFields
     * @param int $id
     * @param string $entityType
     * @return void
     */
    protected static function processChangedFields(array $changedFields, int $id): void
    {
        $oldFields = self::$oldData[$id];

        foreach ($changedFields as $key => $field) {
            if ($key == "ID" || $key == "MODIFY_BY_ID") {
                continue;
            }

            if (empty($field)) {
                self::removeFromHistoryAction($oldFields[$key], $key, $id);
            } else {
                self::updateToHistoryAction($oldFields[$key], $field, $key, $id);
            }
        }
    }
}