<?php
namespace Local\Integrations\Itil;
use Bitrix\Main\Loader;
use CSocNetUserToGroup;
use CUser;
use Exception;

class TaskServices
{
    public static function getUserIdByFullName($fullNameOrNames)
    {
        $nameFilter = is_string($fullNameOrNames)
            ? self::splitFullName($fullNameOrNames)
            : self::parseNamesArray($fullNameOrNames);

        return self::findUserByFilter($nameFilter);
    }

    private static function splitFullName($fullName)
    {
        $names = explode(' ', $fullName);
        return array(
            "LAST_NAME" => $names[0],
            "NAME" => $names[1],
            "SECOND_NAME" => $names[2] ?? null,
        );
    }
    private static function parseNamesArray($names)
    {
        return array(
            "LAST_NAME" => $names['last_name'],
            "NAME" => $names['name'],
            "SECOND_NAME" => $names['second_name'] ?? null,
        );
    }

    private static function findUserByFilter($filter)
    {
        Loader::includeModule('main');

        $filter['ACTIVE'] = 'Y';
        $userList = CUser::GetList(($by = "id"), ($order = "asc"), $filter);
        if ($user = $userList->GetNext()) {
            return $user['ID'];
        }
        return false;
    }

    public function getUserGroups($users)
    {
        Loader::includeModule('socialnetwork');

        $userIds = [];
        foreach ($users as $user) {
            try {
                $userId = $this->getUserIdByFullName($user);
                $userIds[] = $userId;
            } catch (Exception $e) {
                echo $e->getMessage();
                return false;
            }
        }

        $userGroups = [];

        $arFilter = [
            'USER_ID' => $userIds,
            'GROUP_CLOSED' => 'N',
            'GROUP_PROJECT' => 'Y',
            'CLOSED' =>  'N' ,
            'OPERATION_ID' => 'view_all',
        ];

        $rsGroups = CSocNetUserToGroup::GetList(
            [],
            $arFilter,
            false,
            false,
            ['ID', 'GROUP_ID', 'GROUP_NAME', 'USER_ID']
        );

        while ($arGroup = $rsGroups->Fetch()) {
            $userId = $arGroup['USER_ID'];
            $groupId = $arGroup['GROUP_ID'];
            $groupName = $arGroup['GROUP_NAME'];

            $userFullName = $this->getUserFullNameById($userId);
            $userGroups[$userFullName][$groupId] = $groupName;
        }
        return $userGroups;
    }

    private function getUserFullNameById($userId)
    {
        Loader::includeModule('main');

        $rsUser = CUser::GetByID($userId);
        if ($arUser = $rsUser->Fetch()) {
            return $arUser['LAST_NAME'] . ' ' . $arUser['NAME'] . ' ' . $arUser['SECOND_NAME'];
        }
        return false;
    }
}