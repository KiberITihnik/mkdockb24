<?php

namespace BIT\QuickPhrases\EventHandlers\Iblock;

class UserGroupIblockProperty
{
    /**
     * Метод возвращает массив описывающий поведение пользовательского свойства
     */
    public static function GetUserTypeDescription(): array
    {
        return [
            "PROPERTY_TYPE" => "N",
            "USER_TYPE" => "USER_GROUP",
            "DESCRIPTION" => "Привязка к группе пользователей",
            "CheckFields" => [__CLASS__, "CheckFields"],
            "GetLength" => [__CLASS__, "GetLength"],
            "GetPropertyFieldHtml" => [__CLASS__, "GetPropertyFieldHtml"],
            "GetAdminListViewHTML" => [__CLASS__, "GetAdminListViewHTML"],
            "GetPublicViewHTML" => [__CLASS__, "GetPublicViewHTML"],
            "GetSearchContent" => [__CLASS__, "GetSearchContent"],
        ];
    }
    
    /**
     * Метод должен проверить корректность значения свойства и вернуть массив
     * 
     * @param array $arProperty Метаданные свойства. См. https://dev.1c-bitrix.ru/api_help/iblock/fields.php#fproperty
     * @param array $value Значение свойства
     */
    public static function CheckFields(array $arProperty, array $value): array
    {
        $arResult = [];
        if (intval($value["VALUE"])) {
            $by = "c_sort";
            $order = "asc";
            $groups = \CGroup::GetList($by, $order, ["ACTIVE" => "Y"]);
            $bFound = false;
            while ($arGroup = $groups->Fetch()) {
                if ($arGroup["ID"] == $value["VALUE"])
                    $bFound = true;
            }
            if (!$bFound)
                $arResult[] = "Группа пользователей не найдена";
        }
        return $arResult;
    }
    
    /**
     * Метод должен вернуть фактическую длину значения свойства
     * 
     * @param array $arProperty Метаданные свойства. См. https://dev.1c-bitrix.ru/api_help/iblock/fields.php#fproperty
     * @param array $value Значение свойства
     */
    public static function GetLength(array $arProperty, array $value)
    {
        if(is_array($value) && array_key_exists("VALUE", $value))
            return strLen(trim($value["VALUE"]));
        else
            return 0;
    }

    /**
     * Метод должен вернуть безопасный HTML отображения значения свойства в списке элементов административной части.
     * 
     * @param array $arProperty Метаданные свойства. См. https://dev.1c-bitrix.ru/api_help/iblock/fields.php#fproperty
     * @param array $value Значение свойства
     * @param array $strHTMLControlName Имена элементов управления для заполнения значения свойства и его описания
     */
    public static function GetPropertyFieldHtml(array $arProperty, array $value, array $strHTMLControlName): string
    {
        $by = 'id';
        $groups = \CGroup::GetList($by, $order, ["ACTIVE" => "Y"]);
        ob_start();
        ?>
        <select name="<?=$strHTMLControlName["VALUE"]?>">
            <option value="">Выбрать</option>
            <? while($group = $groups->Fetch()): ?>
                <option value="<?=$group["ID"]?>"<?=($value["VALUE"] == $group["ID"] ? " selected=\"selected\"" : "")?>>[<?=$group["ID"]?>] <?=$group["NAME"]?></option>
            <? endwhile; ?>
        </select>
        <?
        $result = ob_get_clean();
        return $result;
    }

    /**
     * Метод должен вернуть безопасный HTML отображения значения свойства в списке элементов административной части.
     * 
     * @param array $arProperty Метаданные свойства. См. https://dev.1c-bitrix.ru/api_help/iblock/fields.php#fproperty
     * @param array $value Значение свойства
     * @param array $strHTMLControlName Имена элементов управления для заполнения значения свойства и его описания
     */
    public static function GetAdminListViewHTML(array $arProperty, array $value, array $strHTMLControlName): string
    {
        $groupId = intval($value["VALUE"]);
        if ($groupId) {
            $group = \CGroup::GetByID($value["VALUE"])->Fetch();
            return "[{$group["ID"]}] " . htmlspecialcharsex($group["NAME"]);
        }
        return "&nbsp;";
    }

    /**
     * Метод должна вернуть безопасный HTML отображения значения свойства в публичной части сайта. 
     * Если она вернет пустое значение, то значение отображаться не будет
     * 
     * @param array $arProperty Метаданные свойства. См. https://dev.1c-bitrix.ru/api_help/iblock/fields.php#fproperty
     * @param array $value Значение свойства
     * @param array $strHTMLControlName Пустой массив.
     */
    public static function GetPublicViewHTML(array $arProperty, array $value, array $strHTMLControlName): string
    {
        $groupId = intval($value["VALUE"]);
        if ($groupId) {
            $arGroup = \CGroup::GetByID($value["VALUE"])->Fetch();
            return "[{$group["ID"]}] " . htmlspecialcharsex($group["NAME"]);
        }
        return "&nbsp;";
    }

    /**
     * Метод должнен вернуть представление значения свойства для модуля поиска.
     * 
     * @param array $arProperty Метаданные свойства. См. https://dev.1c-bitrix.ru/api_help/iblock/fields.php#fproperty
     * @param array $value Значение свойства
     * @param array $strHTMLControlName Пустой массив.
     */
    public static function GetSearchContent(array $arProperty, array $value, array $strHTMLControlName)
    {
        if (strlen($value["VALUE"]) > 0)
            return $value["VALUE"];
        else
            return '';
    }
}