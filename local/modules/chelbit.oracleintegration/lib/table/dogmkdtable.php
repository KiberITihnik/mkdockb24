<?

namespace ChelBit\OracleIntegration\Table;

use Bitrix\Main\Localization\Loc,
    Bitrix\Main\ORM\Data\DataManager,
    Bitrix\Main\ORM\Fields,
    Bitrix\Main\Type;

class DogMKDTable extends DataManager
{
    /**
     * Returns DB table name for entity.
     *
     * @return string
     */
    public static function getTableName()
    {
        return 'DOG_MKD';
    }

    /**
     * Returns entity map definition.
     *
     * @return array
     */
    public static function getMap()
    {
        return [
            new Fields\StringField(
                'LS',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "Лицевой счёт",
                ]
            ),
            new Fields\StringField(
                'FIO',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "ФИО",
                ]
            ),
            new Fields\StringField(
                'ADDRESS_OO',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "Адрес объекта обслуживания",
                ]
            ),
            new Fields\StringField(
                'DOCNMB',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "Номер документа",
                ]
            ),
            new Fields\StringField(
                'DOCDATE',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "Дата выдачи документа",
                ]
            ),
            new Fields\StringField(
                'DOCPLACE',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "Место выдачи документа",
                ]
            ),
            new Fields\StringField(
                'BIRTHDATE',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "Дата рождения",
                ]
            ),
            new Fields\StringField(
                'BIRTHPLACE',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "Место рождения",
                ]
            ),
            new Fields\StringField(
                'EMAIL',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "Электронная почта",
                ]
            ),
            new Fields\StringField(
                'PHONE',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "Телефон",
                ]
            ),
            new Fields\StringField(
                'CREATE_ABON_DATE',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "Дата начала обслуживания",
                ]
            ),
            new Fields\StringField(
                'AMAP_AREA',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "Площадь помещения",
                ]
            ),
            new Fields\StringField(
                'AMAP_MEN',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "Количество проживающих",
                ]
            ),
            new Fields\StringField(
                'AMAP_ROOMS',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "Количество комнат",
                ]
            ),
            new Fields\StringField(
                'ADDRESS_DOST',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "Адрес доставки",
                ]
            ),
            new Fields\StringField(
                'IND',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => "Индекс",
                ]
            ),
        ];
    }
}