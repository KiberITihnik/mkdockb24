<?
namespace ChelBit\TaskDocTemplates;

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

class Helper {
    public static function getTemplatesIblockClass() {
        $class = '\\Bitrix\\Iblock\\Elements\\ElementTaskDocTemplatesTable';
        return class_exists($class) ? $class : null;
    }

    public static function getMonthNameGenitive(int $month) : string {
        $months = [
            1 => 'января',
            2 => 'февраля',
            3 => 'марта',
            4 => 'апреля',
            5 => 'мая',
            6 => 'июня',
            7 => 'июля',
            8 => 'августа',
            9 => 'сентября',
            10 => 'октября',
            11 => 'ноября',
            12 => 'декабря',
        ];
        return $months[$month];
    }

    public static function getMonthNameNominative(int $month) : string
    {
        $months = [
            1 => 'январь',
            2 => 'февраль',
            3 => 'март',
            4 => 'апрель',
            5 => 'май',
            6 => 'июнь',
            7 => 'июль',
            8 => 'август',
            9 => 'сентябрь',
            10 => 'октябрь',
            11 => 'ноябрь',
            12 => 'декабрь',
        ];
        return $months[$month];
    }
}