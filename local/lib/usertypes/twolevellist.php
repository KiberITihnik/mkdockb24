<?php
namespace Local\UserTypes;


use Bitrix\Main\Loader,
    Bitrix\Main\Localization\Loc,
    Bitrix\Iblock;

class TwoLevelList extends IblockPropList
{
    public static function GetItems()
    {
        \Bitrix\Main\Loader::includeModule('iblock');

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
    public function GetUserTypeDescription()
    {
        return array(
            "PROPERTY_TYPE"        => "S",
            "USER_TYPE"            => "TWOLEVELLIST",
            "DESCRIPTION"          => "Двухуровневый список",
            'CLASS_NAME' => __CLASS__,
            'PROPERTY_TYPE' => Iblock\PropertyTable::TYPE_STRING,
            "GetPropertyFieldHtml" => array(__CLASS__, "GetPropertyFieldHtml"),
            "GetPropertyFieldHtmlMulty" => array(__CLASS__, "GetPropertyFieldHtmlMulty"),
            "GetPublicViewHTML"	=>array(__CLASS__,"GetPublicViewHTML"),
            "GetPublicEditHTML"	=>array(__CLASS__,"GetPublicEditHTML"),
        );
    }
    public static function GetPropertyFieldHtml($arProperty, $value, $strHTMLControlName)
    {
        return self::GetPropertyDropdownList(self::GetItems(), $arProperty, $value, $strHTMLControlName, false);
    }

    public static function GetPropertyFieldHtmlMulty($arProperty, $value, $strHTMLControlName)
    {
        $values = array('VALUE' => array());
        foreach ($value as $key => $val)
            $values['VALUE'][] = $val['VALUE'];

        return self::GetPropertyDropdownList(self::GetItems(), $arProperty, $values, $strHTMLControlName, false);
    }

    public static function GetPublicEditHTML($arProperty, $value, $strHTMLControlName)
    {
        return self::GetPropertyFieldHtml($arProperty, $value, $strHTMLControlName);
    }
    public static function GetPublicViewHTML($arProperty, $value, $strHTMLControlName)
    {
        return self::GetPropertyFieldHtml($arProperty, $value, $strHTMLControlName);
    }
    protected static function GetPropertyDropDownList(array $arValues, $arProperty, $value, $strHTMLControlName, $sID = '', $sAttr = ''): string
    {
        if ($arProperty['MULTIPLE'] !== 'Y') { // add empty value
            array_unshift($arValues, [['ID' => '', 'NAME' => GetMessage('IBLOCK_PROP_ELEMENT_LIST_NO_VALUE')]]);
        }
        return static::GetDropdownList($arValues, $strHTMLControlName['VALUE'], $value['VALUE'], ($arProperty['MULTIPLE'] === 'Y'), $arProperty['COL_COUNT'], $sID, $sAttr, ($arProperty['USE_SEARCH'] === 'Y'));
        file_put_contents('/home/bitrix/www/local/Logs/GetDropDownListTwoLevel.log', print_r($arProperty['MULTIPLE'], true), FILE_APPEND);

    }
    protected static function GetDropDownList(array $arValues, $name, $value, $bMultiple = false, $size = 10, $sID = '', $sAttr = '', $bSearch = false): string
    {
        if (!is_array($value)) {
            $value = [$value];
        }

        if ($bMultiple) {
            $html = '<input type="hidden" name="' . $name . '[]" value=""><select size="' . $size . '" name="' . $name . '[]" multiple=multiple';
            $bSearch && ($html .= ' data-search');
        } else {
            $html = '<select name="' . $name . '"';
        }
        if (!empty($sID)) {
            $html .= ' id="' . htmlspecialchars($sID) . '"';
        }
        if (!empty($sAttr)) {
            $html .= ' ' . $sAttr;
        }
        $html .= '>';

        foreach ($arValues as $key => $val) {
            $attr = [];
            if (is_array($val)) {
                if (is_set($val, 'DATA')) {
                    foreach ($val['DATA'] as $kk => $vv) {
                        $attr[] = 'data-' . toLower($kk) . '="' . htmlspecialchars($vv) . '"';
                    }
                }
                foreach ($val as $elem) {
                    //var_dump($elem);
                    $separator = '';
                    $html .= '<option value="' . $elem['ID'] . '"';
                    if (in_array($elem['ID'], $value)) {
                        $html .= ' selected';
                    }
                    if ($elem['PARENT_VALUE']) {
                        $separator = '&emsp; - ';
                    }
                    if (!empty($attr)) {
                        $html .= ' ' . join(' ', $attr);
                    }
                    $html .= '>' . $separator . $elem['NAME'] . '</option>';
                }
            }
        }

        $html .= '</select>';
        return $html;
    }

}