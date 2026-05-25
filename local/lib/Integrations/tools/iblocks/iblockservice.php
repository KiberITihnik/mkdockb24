<?php
namespace Local\Integrations\Tools\Iblocks;


class IblockService
{

    public function __construct()
    {

    }

    public static function getIblockElementsDataAtIdAndFieldName(int $iblockId = 0, string $fieldName = '')
    {
        if (!is_int($iblockId) || $iblockId === 0) return false;
        if (!is_string($fieldName) || $fieldName === '') return false;
        $res = \CIBlockElement::GetIBlockByID($iblockId);
        if ($res === false) return false;

        $select = ['ID', $fieldName];
        $filter = ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y'];
        $dbRow = \CIBlockElement::GetList([], $filter, false, false, $select);
        if (!$dbRow) return false;

        $result = [];
        while($row = $dbRow->fetch())
        {
            $result[$row['ID']] = $row[$fieldName];
        }
        return $result;
    }

    public static function getIBlockEnumPropertyMapIdAndLabel(int $iblockId = 0, int $propertyId = 0) : array
    {
        $dbRes = \CIBlockPropertyEnum::GetList(['ID', 'VALUE'], ['IBLOCK_ID' => $iblockId, 'PROPERTY_ID' => $propertyId]);
        if (!$dbRes) return [];

        $map = [];
        while($enum = $dbRes->fetch())
        {
            $map[$enum['ID']] = $enum['VALUE'];
        }
        return $map;
    }

    public static function getIBlockEnumsListMapIdAndName(int $iblockId = 0) : array
    {
        $dbRes = \CIBlockPropertyEnum::GetList(['PROPERTY_ID', 'PROPERTY_NAME'], ['IBLOCK_ID' => $iblockId]);
        if (!$dbRes) return [];

        $map = [];
        while($enum = $dbRes->fetch())
        {
            $isExistItem = in_array($enum['PROPERTY_ID'], array_keys($map));
            if ($isExistItem) continue;

            $map[$enum['PROPERTY_ID']] = $enum['PROPERTY_NAME'];
        }

        return $map;
    }

}

