<?php
namespace Local\Integrations\Tools\Fields;


class EnumFieldService
{
    public function __construct()
    {

    }

    public static function getAllXmlAndIdKeys($fieldName = '')
    {
        if (!isset($fieldName) || $fieldName === '') return false;

        $fieldId = \CUserTypeEntity::GetList([], ['FIELD_NAME' => $fieldName])->Fetch()['ID'];
        if (!$fieldId) return false;

        $dbRes = \CUserFieldEnum::GetList([], ['USER_FIELD_ID' => $fieldId]);
        if (!$dbRes) return false;

        $result = [];
        while ($item = $dbRes->GetNext()) {
            $result[$item['XML_ID']] = $item['ID'];
        }
        return $result;
    }

    public static function getMapIdAndNameKeys(string $fieldName = '')
    {
        if (!is_string($fieldName) || $fieldName === '') return false;

        $fieldId = \CUserTypeEntity::GetList([], ['FIELD_NAME' => $fieldName])->Fetch()['ID'];
        if (!$fieldId) return false;

        $dbRes = \CUserFieldEnum::GetList([], ['USER_FIELD_ID' => $fieldId]);
        if (!$dbRes) return false;

        $result = [];
        while ($item = $dbRes->GetNext()) {
            $result[$item['ID']] = $item['VALUE'];
        }
        return $result;
    }

    public static function getMapIdAndXmlKeys(string $fieldName = '')
    {
        if (!is_string($fieldName) || $fieldName === '') return false;

        $fieldId = \CUserTypeEntity::GetList([], ['FIELD_NAME' => $fieldName])->Fetch()['ID'];
        if (!$fieldId) return false;

        $dbRes = \CUserFieldEnum::GetList([], ['USER_FIELD_ID' => $fieldId]);
        if (!$dbRes) return false;

        $result = [];
        while ($item = $dbRes->GetNext()) {
            $result[$item['ID']] = $item['XML_ID'];
        }
        return $result;
    }
}
