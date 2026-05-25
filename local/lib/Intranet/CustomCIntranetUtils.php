<?php

namespace Lib\Intranet;

use Bitrix\Main\UserTable;
use CIBlockSection;
use Lib\Handler;
use CPHPCache;
use CUser;

class CustomCIntranetUtils extends \CIntranetUtils
{
    private static $SECTIONS_SETTINGS_CACHE = null;
    private static $cache = null;

    public static function GetDepartmentManager($arDepartments, $skipUserId = false, $bRecursive = false)
    {
        if (!is_array($arDepartments) || empty($arDepartments)) {
            return [];
        }

        if (null == self::$SECTIONS_SETTINGS_CACHE) {
            static::_GetDeparmentsTree();
        }

        $arManagers = [];
        $arManagerIDs = [];
        foreach ($arDepartments as $section_id) {
            $arSection = self::$SECTIONS_SETTINGS_CACHE['DATA'][$section_id];

            if ($arSection['UF_HEAD'] && $arSection['UF_HEAD'] != $skipUserId) {
                $arManagers[$arSection['UF_HEAD']] = null;
                $arManagerIDs[] = $arSection['UF_HEAD'];
            }
        }

        if (count($arManagerIDs) > 0) {
            $dbRes = CUser::GetList('ID', 'ASC', ['ID' => implode('|', array_unique($arManagerIDs))]);
            while ($arUser = $dbRes->GetNext()) {
                $arManagers[$arUser['ID']] = $arUser;
            }
        }

        foreach ($arDepartments as $section_id) {
            $arSection = self::$SECTIONS_SETTINGS_CACHE['DATA'][$section_id];

            $bFound = $arSection['UF_HEAD']
                && $arSection['UF_HEAD'] != $skipUserId
                && array_key_exists($arSection['UF_HEAD'], $arManagers);

            if (!$bFound && $bRecursive && $arSection['IBLOCK_SECTION_ID']) {
                $ar = static::GetDepartmentManager([$arSection['IBLOCK_SECTION_ID']],
                    $skipUserId,
                    $bRecursive);
                $arManagers = $arManagers + $ar;
            }
        }

        return $arManagers;
    }
    public static function GetUserDepartments(int $userId)
    {
        if (!isset(self::$cache[$userId])
            &&
            ($arRes = CUser::GetList('ID', 'ASC',
                ['ID' => $userId],
                ['SELECT' => ['UF_CUSTOM_STRUCTURE'], 'FIELDS' => ['ID']]
            )->Fetch())
        )
        {
            self::$cache[$userId] = $arRes['UF_CUSTOM_STRUCTURE'];
        }

        return self::$cache[$userId] ?? null;
    }

    private static function _GetDeparmentsTree()
    {
        global $CACHE_MANAGER, $DB;

        self::$SECTIONS_SETTINGS_CACHE = [
            'TREE' => [],
            'DATA' => [],
        ];

        $ibDept = Handler::getIblockCode('org_structure');
        if ($ibDept <= 0) {
            return;
        }

        $cache_dir = '/intranet/structure';
        $cache_id = 'intranet|structure2|' . $ibDept;

        $obCache = new CPHPCache();

        if ($obCache->InitCache(30 * 86400, $cache_id, $cache_dir)) {
            self::$SECTIONS_SETTINGS_CACHE = $obCache->GetVars();
        } else {
            $obCache->StartDataCache();

            $CACHE_MANAGER->StartTagCache($cache_dir);

            $CACHE_MANAGER->RegisterTag("iblock_id_" . $ibDept);
            $CACHE_MANAGER->RegisterTag("intranet_users");
            $CACHE_MANAGER->RegisterTag("intranet_department_structure");

            $dbRes = CIBlockSection::GetList(
                ["LEFT_MARGIN" => "ASC"],
                ['IBLOCK_ID' => $ibDept, 'ACTIVE' => 'Y'],
                false,
                ['ID', 'NAME', 'IBLOCK_SECTION_ID', 'UF_HEAD', 'SECTION_PAGE_URL', 'DEPTH_LEVEL',]
            );

            while ($arRes = $dbRes->Fetch()) {
                if (empty($arRes['IBLOCK_SECTION_ID'])) {
                    $arRes['IBLOCK_SECTION_ID'] = 0;
                }

                if (empty(self::$SECTIONS_SETTINGS_CACHE['TREE'][$arRes['IBLOCK_SECTION_ID']])) {
                    self::$SECTIONS_SETTINGS_CACHE['TREE'][$arRes['IBLOCK_SECTION_ID']] = [];
                }

                self::$SECTIONS_SETTINGS_CACHE['TREE'][$arRes['IBLOCK_SECTION_ID']][] = $arRes['ID'];
                self::$SECTIONS_SETTINGS_CACHE['DATA'][$arRes['ID']] = [
                    'ID' => $arRes['ID'],
                    'NAME' => $arRes['NAME'],
                    'IBLOCK_SECTION_ID' => $arRes['IBLOCK_SECTION_ID'],
                    'UF_HEAD' => $arRes['UF_HEAD'],
                    'SECTION_PAGE_URL' => $arRes['SECTION_PAGE_URL'],
                    'DEPTH_LEVEL' => $arRes['DEPTH_LEVEL'],
                    'EMPLOYEES' => []
                ];
            }

            $dbRes = UserTable::getList([
                'filter' => ["=ACTIVE" => 'Y'],
                "select" => ['UF_CUSTOM_STRUCTURE', 'ID']
            ]);

            while ($arRes = $dbRes->fetch()) {
                $customDepartmentList = $arRes['UF_CUSTOM_STRUCTURE'];
                foreach ($customDepartmentList as $customDepartmentId) {
                    if (isset(self::$SECTIONS_SETTINGS_CACHE['DATA'][$customDepartmentId]) && is_array(
                            self::$SECTIONS_SETTINGS_CACHE['DATA'][$customDepartmentId]
                        )) {
                        self::$SECTIONS_SETTINGS_CACHE['DATA'][$customDepartmentId]['EMPLOYEES'][] = $arRes['ID'];
                    }
                }
            }

            $CACHE_MANAGER->EndTagCache();
            $obCache->EndDataCache(self::$SECTIONS_SETTINGS_CACHE);
        }
    }

    public static function GetSubordinateDepartmentsList($USER_ID)
    {
        return CIBlockSection::GetList(
            ['SORT' => 'ASC', 'NAME' => 'ASC'],
            [
                'IBLOCK_ID' => Handler::getIblockCode('org_structure'),
                'UF_HEAD' => $USER_ID,
                'ACTIVE' => 'Y'
            ],
            false,
            ['ID', 'NAME', 'UF_HEAD', 'LEFT_MARGIN', 'RIGHT_MARGIN', 'DEPTH_LEVEL']
        );
    }

    public static function GetDepartmentChilds($arParentSection)
    {
        $arFilter = [
            'IBLOCK_ID' => Handler::getIblockCode('org_structure'),
            '=DEPTH_LEVEL' => $arParentSection['DEPTH_LEVEL'] + 1,
            "ACTIVE" => "Y",
            "SECTION_ID" => $arParentSection["ID"]
        ];

        return CIBlockSection::GetList(['left_margin' => 'asc'],
            $arFilter,
            false,
            ["ID", 'UF_HEAD', 'DEPTH_LEVEL', 'NAME']);
    }
}