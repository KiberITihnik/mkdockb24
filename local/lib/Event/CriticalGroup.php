<?php

namespace Lib\Event;

use CSocNetGroup;

/**
 * Если проект с тегом, нельзя менять название
 */
class CriticalGroup
{
    /**
     * @param $id
     * @param $arFields
     * @return bool
     */
    public static function OnGroupCritical($id, $arFields): bool
    {
        global $APPLICATION;
        global $USER;
        $arGroup = CSocNetGroup::getById($id);
        if (empty($USER)) {
            return true;
        }
        if (!$USER->IsAdmin() && $arFields['IS_FROM_BP'] != 'Y') {
            if ($arGroup['PROJECT'] == 'Y' && preg_match('/Проектный центр,+/', $arGroup['KEYWORDS'])){
                if (!preg_match('/Проектный центр,+/', $arFields['KEYWORDS'])) {
                    $APPLICATION->ThrowException('Вы не можете сбросить тэг Проектный центр!');
                    return false;
                }
                if ($arGroup['NAME'] != $arFields['NAME']) {
                    $APPLICATION->ThrowException('Вы не можете изменять название проекта!');
                    return false;
                }
            }
        }
        return true;
    }
}