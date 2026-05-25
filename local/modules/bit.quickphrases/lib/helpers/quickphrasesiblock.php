<?php
declare(strict_types=1);

namespace BIT\QuickPhrases\Helpers;

use \Bitrix\Main\Loader;
use \Bitrix\Iblock\IblockTable;
use \Bitrix\Iblock\Iblock;
use \Bitrix\Iblock\SectionTable;
use \Bitrix\Main\Config\Option;
use \Bitrix\Main\Entity\ReferenceField;

class QuickPhrasesIblock
{
    const IBLOCK_API_CODE = 'QuickPhrases';

    /**
     * Получение элементов инфоблока
     * 
     * @param array $userGroups группы, в которых состоит пользователь. 
     * Нужны для фильтра по свойству инфоблока 'GROUP', в котором указаны ID групп
     * 
     * @return array
     */
    public static function getData($userGroups): array
    {
        $iblockId = Option::get("bit.quickphrases", "iblock_id");
        if (!$iblockId) {
            return [];
        }

        $iblockEntity = static::getDataClass($iblockId);
        $iblockData = $iblockEntity::getList([
            'filter' => [
                'WF_PARENT_ELEMENT_ID' => false,
                'GROUP_IBLOCK_GENERIC_VALUE' => $userGroups,
                'ACTIVE' => 'Y',
                'SECTION_ACTIVE' => 'Y',
            ],
            'select' => [
                '*', 
                'GROUP_' => 'GROUP',
                'SECTION_ACTIVE' => 'SECTION.ACTIVE',
            ],
            'runtime' => [
                new ReferenceField(
                    'SECTION',
                    'Bitrix\Iblock\SectionTable',
                    ['=this.IBLOCK_SECTION_ID' => 'ref.ID']
                ),
            ],
        ]);

        $uniqueData = [];
        $encounteredIds = [];
        while ($iblockElement = $iblockData->fetch()) {
            if (!in_array($iblockElement['ID'], $encounteredIds)) {
                $encounteredIds[] = $iblockElement['ID'];
                $uniqueData[] = $iblockElement;
            }
        }

        return $uniqueData;
    }

    /**
     * Получение класса сущности инфоблока
     * 
     * @return string
     */
    public static function getDataClass($iblockId): string
    {
        $iblockObject = Iblock::wakeUp($iblockId);
        return $iblockObject->getEntityDataClass();
    }

    /**
     * Получение данных по разделам инфоблока 'Быстрые ответы'
     * 
     * @param array $sectionIds
     * @return array $sections
     */
    public static function getSectionsData(array $sectionIds): array
    {
        $sections = SectionTable::getList([
            'filter' => [
                'ID' => $sectionIds,
                'ACTIVE' => 'Y',
            ], 
            'select' =>  ['NAME', 'ID'],
        ])->fetchAll();

        return $sections;
    }

    /**
     * Создание инфоблока 'Быстрые ответы'
     * 
     * @return int $iblockId
     */
    public static function createQuickPhrasesIblock(): int
    {
        if (!Loader::includeModule("iblock")) {
            return false;
        }

        $iblock = IblockTable::getList([
            'filter' => [
                'API_CODE' => self::IBLOCK_API_CODE,
            ],
        ])->fetch();
        if ($iblock) {
            return $iblock['ID'];
        }

        $quickPhrasesIblock = new \CIblock;
        $iblockFields = [
            "ACTIVE" => "Y",
            "NAME" => "Быстрые ответы",
            "SITE_ID" => ["s1"],
            "IBLOCK_TYPE_ID" => "lists",
            "API_CODE" => self::IBLOCK_API_CODE,
            "VERSION" => 2,
        ];
        $iblockId = $quickPhrasesIblock->Add($iblockFields);

        self::addIblockProperties($iblockId);

        return $iblockId;
    }

    /**
     * Добавление свойств к инфоблоку
     * 
     * @param string $iblockId 
     * @return void
     */
    public static function addIblockProperties($iblockId): void
    {
        $iblockProperties = [
            [
                "NAME" => "Могут использовать группы",
                "ACTIVE" => "Y",
                "CODE" => "GROUP",
                "PROPERTY_TYPE" => "N",
                "IS_REQUIRED" => 'Y',
                "IBLOCK_ID" => $iblockId,
                "SORT" => 1,
                "USER_TYPE" => 'USER_GROUP',
                'MULTIPLE' => 'Y',
            ],
        ];

        $property = new \CIBlockProperty;
        foreach ($iblockProperties as $key => $value) {
            $propId = $property->Add($value);
        }
    }

    /**
     * Удаление инфоблока 'Быстрые ответы'
     * 
     * @return bool
     */
    public static function deleteQuickPhrasesIblock(): bool
    {
        $quickPhrasesIblock = IblockTable::getList([
            'filter' => [
                'API_CODE' => self::IBLOCK_API_CODE,
            ],
        ])->fetch();
        if (empty($quickPhrasesIblock)) {
            return false;
        }

        if (!\CIblock::Delete($quickPhrasesIblock['ID'])) {
            return false;
        }
        
        return true;
    }

    // public static function getIblockId()
    // {
    //     $iblock = IblockTable::getList([
    //         'filter' => [
    //             'API_CODE' => self::IBLOCK_API_CODE,
    //         ],
    //     ])->fetch();
    //     if (!$iblock) {
    //         return false;
    //     }

    //     return $iblock['ID'];
    // }
}