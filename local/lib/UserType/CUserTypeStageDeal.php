<?php
namespace Lib\UserType;
use Bitrix\Main\Loader,
    Bitrix\Main\Localization\Loc,
    Bitrix\Iblock;

class CUserTypeStageDeal
{
    public static function GetUserTypeDescription()
    {
        return array(
            'USER_TYPE_ID' => 'stage_deal', //Уникальный идентификатор типа свойств
            'USER_TYPE' => 'STAGEDEAL',
            'CLASS_NAME' => __CLASS__,
            'DESCRIPTION' => 'Стадии сделок',
            'PROPERTY_TYPE' => Iblock\PropertyTable::TYPE_STRING,
            'ConvertToDB' => [__CLASS__, 'ConvertToDB'],
            'ConvertFromDB' => [__CLASS__, 'ConvertFromDB'],
            'GetPropertyFieldHtml' => [__CLASS__, 'GetPropertyFieldHtml'],
        );
    }

    public static function ConvertFromDB($arProperty, $value, $format = '')
    {
        return $value;
    }

    public static function ConvertToDB($arProperty, $value)
    {
        $value['VALUE'] = $value['VALUE']['STAGE_DEAL'];
        return $value;
    }

    public static function GetPropertyFieldHtml($arProperty, $value, $arHtmlControl)
    {
        $status             = STAGE_DEAL;
        $statusSmart        = STAGE_DYNAMIC_ZNI;
        $statusSmartRobot   = STAGE_DYNAMIC_ROBOT;

        $dealStatuses = \CCrmStatus::GetStatus( $status );
        $smartStatuses = \CCrmStatus::GetStatus($statusSmart);
        $robotStatuses = \CCrmStatus::GetStatus($statusSmartRobot);

        $fieldName  =  htmlspecialcharsbx($arHtmlControl['VALUE']);
        $arValue    =  $value['VALUE'];

        $select = '<select name="'. $fieldName .'[STAGE_DEAL]">';

        $groupedStatuses = [
            'Сделки' => $dealStatuses,
            'Смарт-процесс (ЗНИ)' => $smartStatuses,
            'Смарт-процесс (Роботизация)' => $robotStatuses
        ];

        foreach ($groupedStatuses as $groupName => $statuses) {
            if (!empty($statuses)) {
                $select .= '<optgroup label="'. $groupName .'">';
                foreach ($statuses as $stage) {
                    $selected = ($arValue == $stage['STATUS_ID']) ? 'selected="selected"' : '';
                    $select .= '<option value="'. $stage['STATUS_ID'] .'" '. $selected .'>'. $stage['NAME'] .'</option>';
                }
                $select .= '</optgroup>';
            }
        }

        $select .= '</select>';
        return $select;
    }
}