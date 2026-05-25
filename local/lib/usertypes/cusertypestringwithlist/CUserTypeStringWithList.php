<?php
namespace Local\UserTypes;

use Local\Integrations\Tools;

class CUserTypeStringWithList
{
    private const USER_TYPE_ID = 'string_with_list';
    private const USER_TYPE    = 'STRING_WITH_LIST';
    private const PROP_ENUM_PREFIX = '_PROPERTY_ENUM_';


    public static function GetUserTypeDescription() : array
    {
        return array(
            'USER_TYPE_ID'  => self::USER_TYPE_ID,
            'USER_TYPE'     => self::USER_TYPE,
            'CLASS_NAME'    => __CLASS__,
            'DESCRIPTION'   => 'Строка со списком',
            'PROPERTY_TYPE' => \Bitrix\Iblock\PropertyTable::TYPE_STRING,

            'ConvertToDB'           => [__CLASS__, 'ConvertToDB'],
            'ConvertFromDB'         => [__CLASS__, 'ConvertFromDB'],
            'GetPropertyFieldHtml'  => [__CLASS__, 'GetPropertyFieldHtml'],

            'GetPublicViewHTML'     => [__CLASS__, 'GetPublicViewHTML'],
            'GetPublicEditHTML'     => [__CLASS__, 'GetPublicEditHTML'],
        );
    }

    public static function ConvertFromDB($arProperty, $value, $format = '')
    {
        return $value;
    }

    public static function ConvertToDB($arProperty, $value)
    {
        $value['VALUE'] = htmlspecialcharsbx($value['VALUE']);
        return $value;
    }

    public static function GetPropertyFieldHtml($arProperty, $value, $arHtmlControl)
    {
        $asset = \Bitrix\Main\Page\Asset::getInstance();
        $asset->addString('<script> BX.ready( function () { BX.StringWithList.onGetPropertyFieldHtml(); }); </script>');
    }

    public static function GetPublicViewHTML($arProperty, $value, $arHtmlControl)
    {
        return '<span class="main-grid-cell-content" data-prevent-default="true">'.$value['VALUE'].'</span>';
    }

    public static function GetPublicEditHTML($arProperty, $value, $arHtmlControl)
    {
        $html  = '<input type="text" name="'.$arHtmlControl['VALUE'].'" ';
        $html .= 'value="'.$value['VALUE'].'" ';
        $html .= 'size="'.$arProperty['COL_COUNT'].'">';

        $iBlockId       = (int) $arProperty['IBLOCK_ID'];
        $enumPropertyId = (int) explode(self::PROP_ENUM_PREFIX, $arProperty['CODE'])[1];

        $list = Tools\Iblocks\IblockService::getIBlockEnumPropertyMapIdAndLabel($iBlockId, $enumPropertyId);

        global $APPLICATION;
        $isEditFieldInElementUrl = (strpos($APPLICATION->GetCurDir(), 'services/lists/') !== false
                                &&  strpos($APPLICATION->GetCurDir(), 'element/0/') !== false);

        if ($isEditFieldInElementUrl) {
            $html .= '<select name="' . $arProperty['CODE'] . '" onchange="StringWithList.setInputValue(this)">';
            $html .= '<option value="placeholder" disabled selected>Выбрать из списка</option>';
            foreach ($list as $key => $value) {
                $html .= '<option value="' . $value . '">' . $value . '</option>';
            }
            $html .= '</select>';
        }

        return $html;
    }

    public static function getIBlockEnumsList(string $iBlockId = '') : array            // AJAX Call
    {
        $iBlockId = (int) $iBlockId;
        return Tools\Iblocks\IblockService::getIBlockEnumsListMapIdAndName($iBlockId);
    }

}
