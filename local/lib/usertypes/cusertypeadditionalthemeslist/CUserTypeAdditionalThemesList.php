<?php
namespace Local\UserTypes;

class CUserTypeAdditionalThemesList
{
    private const DEAL_CARD_URL          = 'crm/deal/details/';
    private const IS_NOT_ACTIVE_VALUE_ID = '237';       // Prod - 237  BitrixC5 - 162


    public static function onCrmEntityEditorInitialize()
    {
        global $APPLICATION;
        $isNeedUrl = (strpos($APPLICATION->GetCurDir(), self::DEAL_CARD_URL) !== false);
        if (!$isNeedUrl) return;

        $asset = \Bitrix\Main\Page\Asset::getInstance();
        $asset->addString('<script> BX.ready( function () { BX.AdditionalThemesList.main(); }); </script>');
    }

    public static function getAllElementsList() : array         // AJAX Call
    {
        $list = [];
        $allElements = self::getStructuredTwoLevelList();

        $parentsId = [];
        foreach ($allElements as $element) {
            $add = ['ID' => $element['ID'], 'VALUE' => $element['NAME']];

            $isChild = ($element['PARENT_VALUE'] !== null && is_string($element['PARENT_VALUE']) && $element['PARENT_VALUE'] !== '');
            if ($isChild)
            {
                $add['CHILD'] = 'Y';
                $add['PARENT_VALUE'] = $element['PARENT_VALUE'];

                $parentsId[] = $element['PARENT_VALUE'];
            }

            $list[] = $add;
        }
        unset($element);
        $parentsId = array_unique($parentsId);

        foreach ($list as $key => $value)
        {
            $isParent = in_array($value['ID'], $parentsId);
            if (!$isParent) continue;

            $value['PARENT'] = 'Y';
            $list[$key] = $value;
        }
        unset($value);

        return $list;
    }

    private static function getStructuredTwoLevelList() : array
    {
        $result = [];

        $parents = self::getFirstLevelList();
        foreach ($parents as $parent)
        {
            $result[] = $parent;

            $children = self::getSecondLevelList($parent['ID']);
            foreach ($children as $child)
            {
                $result[] = $child;
            }
        }

        return $result;
    }

    private static function getFirstLevelList() : array
    {
        $allElements = self::getAllElements();
        $result = [];

        foreach ($allElements as $element) {
            if (!$element['PARENT_VALUE']) {
                $result[] = $element;
            }
        }

        return $result;
    }

    private static function getSecondLevelList(string $firstLevelElementId = '') : array
    {
        if ($firstLevelElementId === '') return [];

        $allElements = self::getAllElements();
        $result = [];

        foreach ($allElements as $element) {
            $element['PARENT_VALUE'] = (string) intval($element['PARENT_VALUE']);
            if ($element['PARENT_VALUE'] === $firstLevelElementId) {
                $result[] = $element;
            }
        }

        return $result;
    }

    private static function getAllElements() : array
    {
        return \Bitrix\Iblock\Elements\ElementAdditionalthemesdealsTable::getList([
            'select' => ['ID', 'NAME', 'PARENT_' => 'PARENT_ELEMENT', 'IS_ACTIVE_' => 'IS_ACTIVE'],
            'filter' => ['=ACTIVE' => 'Y', '!=IS_ACTIVE_VALUE' => self::IS_NOT_ACTIVE_VALUE_ID],
            'order' => ['NAME' => 'ASC'],
        ])->fetchAll();
    }

}