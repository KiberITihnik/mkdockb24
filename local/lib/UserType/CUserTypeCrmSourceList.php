<?php
namespace Lib\UserType;
use Bitrix\Crm\StatusTable;
use Bitrix\Iblock;

class CUserTypeCrmSourceList
{
    const USER_TYPE = 'CRMSOURCELIST';

    public static function GetUserTypeDescription()
    {
        return array(
            'USER_TYPE' => self::USER_TYPE,
            'CLASS_NAME' => __CLASS__,
            'DESCRIPTION' => 'Каналы связи (crm)',
            'PROPERTY_TYPE' => Iblock\PropertyTable::TYPE_STRING,
            'ConvertToDB' => [__CLASS__, 'ConvertToDB'],
            'ConvertFromDB' => [__CLASS__, 'ConvertFromDB'],
            'GetPropertyFieldHtml' => [__CLASS__, 'GetPropertyFieldHtml'],
            'GetPropertyFieldHtmlMulty' => [__CLASS__, 'GetPropertyFieldHtmlMulty'],
            'GetPublicEditHTML' => [__CLASS__, 'GetPropertyFieldHtmlMulty'],
        );
    }

    public static function ConvertFromDB($arProperty, $value, $format = '')
    {
        return $value;
    }

    public static function ConvertToDB($arProperty, $value)
    {
        return $value;
    }

    public static function GetPropertyFieldHtml($arProperty, $value, $arHtmlControl)
    {
        $sources = StatusTable::getList([
            'filter' => ['ENTITY_ID' => StatusTable::ENTITY_ID_SOURCE],
            'select' => ['STATUS_ID', 'NAME'],
        ])->fetchAll();

        $fieldName  =  htmlspecialcharsbx($arHtmlControl['VALUE']);
        $arValue    =  $value['VALUE'];

        $request = \Bitrix\Main\Context::getCurrent()->getRequest();
        $multiple = '';
        if ($request->isAdminSection() && $arProperty['MULTIPLE'] == 'Y') {
            $multiple = 'multiple';
            $fieldName .= '[]';
            $arValue = array_map(function ($item) {
                return $item['VALUE'];
            }, $value);
        }

        $select = '<select name="'. $fieldName .'" '.$multiple.'><option value=""'. (empty($arValue) ? ' selected="selected"' : '') .'>(не установлено)</option>';
        foreach ($sources as $source){
            if((is_array($arValue) && in_array($source['STATUS_ID'], $arValue)) || ($arValue == $source['STATUS_ID'])) {
                $select .= '<option value="'. $source['STATUS_ID'] .'" selected="selected">'. $source['NAME'] .'</option>';
            } else {
                $select .= '<option value="'. $source['STATUS_ID'] .'">'. $source['NAME'] .'</option>';
            }

        }
        $select .= '</select>';
        return $select;
    }

    public static function GetPropertyFieldHtmlMulty($arProperty, $value, $arHtmlControl)
    {
      return self::GetPropertyFieldHtml($arProperty, $value, $arHtmlControl);
    }
}