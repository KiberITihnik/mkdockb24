<?php

namespace Local\Integrations\Tools\Users;

use Bitrix\Main\Loader;

class UserService
{
    public function __construct()
    {

    }

    public static function findUserByMaskFIO($fio, $mask = '')
    {
        $arOkMasks = ['FIO', 'FOI', 'IOF', 'IFO', 'OFI', 'OIF'];
        if (!in_array($mask, $arOkMasks, true)) $mask = 'IOF';

        $arFio = explode(' ', $fio);
        if (count($arFio) !== 3) return '';

        $specName = str_replace('.', '', $arFio[strpos($mask, 'I')]);
        $specSurName = str_replace('.', '', $arFio[strpos($mask, 'O')]);
        $specFamily = str_replace('.', '', $arFio[strpos($mask, 'F')]);

        $arUsers = [];
        $arFields = ['ID', 'NAME', 'SECOND_NAME'];
        $dbRes = \CUser::GetList(($by = "id"), ($order = "asc"), ['NAME' => $specFamily], ['FIELDS' => $arFields]);
        while ($res = $dbRes->Fetch()) $arUsers[] = $res;

        $isFindUser = false;
        $resUserID = '';
        //  Есть полные Имя и Отчество сотрудника
        foreach ($arUsers as $cUser) {
            if ($isFindUser) continue;
            $isMatch = (mb_strtolower($specName) === mb_strtolower($cUser['NAME'])
                && mb_strtolower($specSurName) === mb_strtolower($cUser['SECOND_NAME']));
            if ($isMatch) {
                $isFindUser = true;
                $resUserID = $cUser['ID'];
            }
        }
        unset($cUser);

        //  Есть только полное Имя сотрудника
        if (!$isFindUser) {
            foreach ($arUsers as $cUser) {
                if ($isFindUser) continue;
                $isMatch = (mb_strtolower($specName) === mb_strtolower($cUser['NAME']));
                if ($isMatch) {
                    $isFindUser = true;
                    $resUserID = $cUser['ID'];
                }
            }
            unset($cUser);
        }

        //  Есть только инициалы сотрудника
        if (!$isFindUser) {
            foreach ($arUsers as $cUser) {
                if ($isFindUser) continue;
                $isMatch = (mb_substr(mb_strtolower($specName), 0, 1) === mb_substr(mb_strtolower($cUser['NAME']), 0, 1)
                    && mb_substr(mb_strtolower($specSurName), 0, 1) === mb_substr(mb_strtolower($cUser['SECOND_NAME']), 0, 1));
                if ($isMatch) {
                    $isFindUser = true;
                    $resUserID = $cUser['ID'];
                }
            }
            unset($cUser);
        }

        return $resUserID;
    }

    public static function getUserByIdDataFIO($userId = '')
    {
        if (!isset($userId) || intval($userId) <= 0) return false;

        $user = \CUser::GetByID($userId)->fetch();
        if ($user === false) return false;

        $result = $user['LAST_NAME'].' '.$user['NAME'].' '.$user['SECOND_NAME'];
        return $result;
    }

    public static function getAllUsersWithIdAndDataFIO()
    {
        $result = [];
        $select = ['ID', 'LAST_NAME', 'NAME', 'SECOND_NAME'];

        $dbUsers = \CUser::GetList(($by='ID'), ($order='ASC'), $filter=[], ['FIELDS' => $select]);
        if (!$dbUsers) return false;
        while ($user = $dbUsers->fetch()) {
            $result[$user['ID']] = $user['LAST_NAME'].' '.$user['NAME'].' '.$user['SECOND_NAME'];
        }
        return $result;
    }

    public static function getUserDepartments(int $userId = 0) : array
    {
        if (!isset($userId) || $userId === 0) return [];

        $filter = ['=ID' => $userId];
        $select = ['ID', 'UF_DEPARTMENT'];
        $dbRes = \Bitrix\Main\UserTable::getList(['filter' => $filter, 'select' => $select]);

        $departments = $dbRes->fetch()['UF_DEPARTMENT'];
        if (!is_array($departments) || count($departments) === 0) return [];

        return $departments;
    }
    public static function isUserAdmin($userId) {
        if (!Loader::includeModule('main')) {
            return false;
        }

        $userGroups = \Bitrix\Main\UserGroupTable::getList([
            'select' => ['GROUP_ID'],
            'filter' => ['USER_ID' => $userId]
        ])->fetchAll();

        foreach ($userGroups as $group) {
            if ($group['GROUP_ID'] == 1) {
                return true;
            }
        }

        return false;
    }
}