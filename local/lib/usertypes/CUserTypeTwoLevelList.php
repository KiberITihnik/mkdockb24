<?php
namespace Local\UserTypes;

use \Bitrix\Main,
    \Bitrix\Main\Localization\Loc,
    \Bitrix\Main\UserField;

use Bitrix\Main\Diag;

class CUserTypeTwoLevelList
{
    const USER_TYPE_ID = 'twolevellist';

    /**
     * Метод возвращает массив описания собственного типа свойств
     * @return array
     */
    public static function GetUserTypeDescription()
    {
        return array(
            'USER_TYPE_ID' => self::USER_TYPE_ID, //Уникальный идентификатор типа свойств
            'BASE_TYPE' => \CUserTypeManager::BASE_TYPE_STRING,
            'CLASS_NAME' => __CLASS__,
            'DESCRIPTION' => 'Список двухуровневый',
           // 'EDIT_CALLBACK' => [static::class, 'renderEdit'],
           // 'VIEW_CALLBACK' => [static::class, 'renderView'],
           // 'USE_FIELD_COMPONENT' => true

        );
    }

    /**
     * Обязательный метод для определения типа поля таблицы в БД при создании свойства
     * @param $arUserField
     * @return string
     */
    public static function GetDBColumnType($arUserField)
    {
        global $DB;
        switch(strtolower($DB->type))
        {
            case "mysql":
                return "text";
            case "oracle":
                return "varchar2(2000 char)";
            case "mssql":
                return "varchar(2000)";
        }
        return "text";
    }

    /**
     * Эта функция вызывается перед сохранением метаданных свойства в БД.
     *
     * <p>Она должна "очистить" массив с настройками экземпляра типа свойства.
     * Для того, чтобы случайно/намеренно никто не записал туда всякой фигни.</p>
     * @param array $arUserField Массив описывающий поле. <b>Внимание!</b> это описание поля еще не сохранено в БД!
     * @return array Массив который в дальнейшем будет сериализован и сохранен в БД.
     * @static
     */
    public static function PrepareSettings($arUserField)
    {
        $size = intval($arUserField["SETTINGS"]["SIZE"]);
        $rows = intval($arUserField["SETTINGS"]["ROWS"]);
        $min = intval($arUserField["SETTINGS"]["MIN_LENGTH"]);
        $max = intval($arUserField["SETTINGS"]["MAX_LENGTH"]);

        return array(
            "SIZE" => ($size <= 1 ? 20 : ($size > 255 ? 225 : $size)),
            "ROWS" => ($rows <= 1 ? 1 : ($rows > 50 ? 50 : $rows)),
            "REGEXP" => $arUserField["SETTINGS"]["REGEXP"],
            "MIN_LENGTH" => $min,
            "MAX_LENGTH" => $max,
            "DEFAULT_VALUE" => $arUserField["SETTINGS"]["DEFAULT_VALUE"],
        );
    }

    /**
     * Получаем список значений
     * @param $arUserField
     * @return array|bool|\CDBResult
     */

    public static function GetList($arUserField)
    {
        $res = \Bitrix\Iblock\Elements\ElementAdditionalthemesdealsTable::getList([
            'select' => ['ID', 'NAME', 'PARENT_' => 'PARENT_ELEMENT'],
            'filter' => ['=ACTIVE' => 'Y'],
            'order'  => ['SORT' => 'ASC'],
        ])->fetchAll();
        $result = [];
        foreach ($res as $element) {
            if (!$element['PARENT_VALUE']) {
                $result[$element['ID']][] =  $element;
            } else {
                $result[$element['PARENT_VALUE']][] =  $element;
            }
        }

        return $result;
    }

    /**
     * Эта функция вызывается при выводе формы редактирования значения свойства.
     *
     * <p>Возвращает html для встраивания в ячейку таблицы.
     * в форму редактирования сущности (на вкладке "Доп. свойства")</p>
     * <p>Элементы $arHtmlControl приведены к html безопасному виду.</p>
     * @param array $arUserField Массив описывающий поле.
     * @param array $arHtmlControl Массив управления из формы. Содержит элементы NAME и VALUE.
     * @return string HTML для вывода.
     * @static
     */
    public static function GetEditFormHTML($arUserField, $arHtmlControl)
    {
        if(($arUserField['ENTITY_VALUE_ID']<1) && strlen($arUserField['SETTINGS']['DEFAULT_VALUE'])>0)
            $arHtmlControl['VALUE'] = intval($arUserField['SETTINGS']['DEFAULT_VALUE']);

        $result = '';
        $rsEnum = call_user_func_array(
            array($arUserField['USER_TYPE']['CLASS_NAME'], 'GetList'),
            array(
                $arUserField,
            )
        );
        if(!$rsEnum)
            return '';

        $bWasSelect = false;
        $result2 = '';
        foreach ($rsEnum as $arEnum)
        {
            $bSelected = (
                ($arHtmlControl['VALUE']==$arEnum['ID']) ||
                ($arUserField['ENTITY_VALUE_ID']<=0 && $arEnum['DEF']=='Y') //Можно сделать логику для дефолтного значения
            );
            $bWasSelect = $bWasSelect || $bSelected;
            $result2 .= '<option value="'.$arEnum['ID'].'"'.($bSelected? ' selected': '').'>'.$arEnum['VALUE'].'</option>';
        }

        if($arUserField["SETTINGS"]["LIST_HEIGHT"] > 1)
        {
            $size = ' size="'.$arUserField['SETTINGS']['LIST_HEIGHT'].'"';
        }
        else
        {
            $arHtmlControl['VALIGN'] = 'middle';
            $size = '';
        }

        $result = '<select name="'.$arHtmlControl['NAME'].'"'.$size.($arUserField['EDIT_IN_LIST']!="Y"? ' disabled="disabled" ': '').'>';
        if($arUserField["MANDATORY"]!="Y")
        {
            $result .= '<option value=""'.(!$bWasSelect? ' selected': '').'>'.htmlspecialcharsbx(self::getEmptyCaption($arUserField)).'</option>';
        }
        $result .= $result2;
        $result .= '</select>';
        file_log($result, 'forms');
        return $result;
    }

    /**
     * Получаем HTML для списка элементов в админке
     * @param $arUserField
     * @param $arHtmlControl
     * @return mixed|string
     */
    public static function GetAdminListViewHTML($arUserField, $arHtmlControl)
    {
        static $cache = array();
        $empty_caption = '&nbsp;';
        $rsEnum = '';
        if(!array_key_exists($arHtmlControl['VALUE'], $cache))
        {
            $rsEnum = call_user_func_array([$arUserField['USER_TYPE']['CLASS_NAME'], 'GetList'], [$arUserField]);
            if(!$rsEnum)
                return $empty_caption;

            foreach ($rsEnum as $arEnum){
                $cache[$arEnum["ID"]] = $arEnum["VALUE"];
            }
        }
        if(!array_key_exists($arHtmlControl["VALUE"], $cache))
            $cache[$arHtmlControl["VALUE"]] = $empty_caption;
        return $cache[$arHtmlControl["VALUE"]];
    }

    /**
     * Получаем текст для пустого значения свойства
     * @param $arUserField
     * @return mixed|string|string[]
     */
    protected static function getEmptyCaption($arUserField)
    {
        return $arUserField["SETTINGS"]["CAPTION_NO_VALUE"] <> ''
            ? $arUserField["SETTINGS"]["CAPTION_NO_VALUE"]
            : 'Пользователь не выбран';
    }

    /**
     * Получить HTML для редактирования свойства в списке админ-панели
     * @param $arUserField
     * @param $arHtmlControl
     * @return string
     */
    public static function GetAdminListEditHTML($arUserField, $arHtmlControl)
    {

        $rsEnum = call_user_func_array(
            array($arUserField["USER_TYPE"]["CLASS_NAME"], "getList"),
            array(
                $arUserField,
            )
        );
        if(!$rsEnum)
            return '';

        if($arUserField["SETTINGS"]["LIST_HEIGHT"] > 1)
            $size = ' size="'.$arUserField["SETTINGS"]["LIST_HEIGHT"].'"';
        else
            $size = '';

        $result = '<select name="'.$arHtmlControl["NAME"].'"'.$size.($arUserField["EDIT_IN_LIST"]!="Y"? ' disabled="disabled" ': '').'>';
        if($arUserField["MANDATORY"]!="Y")
        {
            $result .= '<option value=""'.(!$arHtmlControl["VALUE"]? ' selected': '').'>'.htmlspecialcharsbx(self::getEmptyCaption($arUserField)).'</option>';
        }
        foreach ($rsEnum as $key => $arEnum)
        {
            $result .= '<option value="'.$arEnum["ID"].'"'.($arHtmlControl["VALUE"]==$arEnum["ID"]? ' selected': '').'>'.$arEnum["VALUE"].'</option>';
        }
        $result .= '</select>';

        return $result;
    }

    /**
     * Получаем HTML блок для фильтрации списка эдементов по этому свойству
     * @param $arUserField
     * @param $arHtmlControl
     * @return string
     */
    public static function GetFilterHTML($arUserField, $arHtmlControl)
    {
        if(!is_array($arHtmlControl["VALUE"]))
            $arHtmlControl["VALUE"] = array();

        $rsEnum = call_user_func_array(
            array($arUserField["USER_TYPE"]["CLASS_NAME"], "getList"),
            array(
                $arUserField,
            )
        );
        if(!$rsEnum)
            return '';

        if($arUserField["SETTINGS"]["LIST_HEIGHT"] < 5)
            $size = ' size="5"';
        else
            $size = ' size="'.$arUserField["SETTINGS"]["LIST_HEIGHT"].'"';

        $result = '<select multiple name="'.$arHtmlControl["NAME"].'[]"'.$size.'>';
        $result .= '<option value=""'.(!$arHtmlControl["VALUE"]? ' selected': '').'>'.GetMessage("MAIN_ALL").'</option>';
        foreach ($rsEnum as $key => $arEnum) {
            $result .= '<option value="'.$arEnum["ID"].'"'.(in_array($arEnum["ID"], $arHtmlControl["VALUE"])? ' selected': '').'>'.$arEnum["VALUE"].'</option>';
        }
        $result .= '</select>';
        return $result;
    }
}


/*

public static function GetEditFormHTMLMulty($arUserField, $arHtmlControl)
{
    $rsEnum = call_user_func_array([$arUserField['USER_TYPE']['CLASS_NAME'], 'GetList'], [$arUserField,]);

    if(!$rsEnum){
        return '';
    }

    $result = '<select multiple name="'.$arHtmlControl["NAME"].'" size="'.$arUserField["SETTINGS"]["LIST_HEIGHT"].'"'.($arUserField["EDIT_IN_LIST"]!="Y"? ' disabled="disabled" ': ''). '>';

    if($arUserField["MANDATORY"] <> "Y")
    {
        $result .= '<option value=""'.(!$arHtmlControl["VALUE"]? ' selected': '').'>'.htmlspecialcharsbx(self::getEmptyCaption($arUserField)).'</option>';
    }
    foreach ($rsEnum as $arEnum)
    {
        $bSelected = (
            (in_array($arEnum['ID'], $arHtmlControl["VALUE"])) ||
            ($arUserField['ENTITY_VALUE_ID']<=0 && $arEnum['DEF']=='Y') //Можно сделать логику для дефолтного значения
        );
        $result .= '<option value="'.$arEnum["ID"].'"'.($bSelected? ' selected': '').'>'.$arEnum["VALUE"].'</option>';
    }
    $result .= '</select>';

    return $result;
}

public static function GetAdminListEditHTMLMulty($arUserField, $arHtmlControl)
{

    if(!is_array($arHtmlControl["VALUE"]))
        $arHtmlControl["VALUE"] = array();

    $rsEnum = call_user_func_array(
        array($arUserField["USER_TYPE"]["CLASS_NAME"], "getlist"),
        array(
            $arUserField,
        )
    );
    if(!$rsEnum)
        return '';

    $result = '<select multiple name="'.$arHtmlControl["NAME"].'" size="'.$arUserField["SETTINGS"]["LIST_HEIGHT"].'"'.($arUserField["EDIT_IN_LIST"]!="Y"? ' disabled="disabled" ': '').'>';
    if($arUserField["MANDATORY"]!="Y")
    {
        $result .= '<option value=""'.(!$arHtmlControl["VALUE"]? ' selected': '').'>'.htmlspecialcharsbx(self::getEmptyCaption($arUserField)).'</option>';
    }
    foreach ($rsEnum as $arEnum)
    {
        $result .= '<option value="'.$arEnum["ID"].'"'.(in_array($arEnum["ID"], $arHtmlControl["VALUE"])? ' selected': '').'>'.$arEnum["VALUE"].'</option>';
    }
    $result .= '</select>';
    return $result;
}

