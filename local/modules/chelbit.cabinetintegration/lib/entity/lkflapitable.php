<?php

namespace ChelBit\CabinetIntegration\Entity;

use Bitrix\Main\Entity;
use ChelBit\CabinetIntegration\Dictionary;

class LkFlApiTable extends Entity\DataManager
{
    public static function getTableName()
    {
        return 'b_tmp_send_adpu_to_lkfl_tasks';
    }

    public static function getMap()
    {
        return array(
            new Entity\IntegerField('ID', [
                'primary' => true,
                'autocomplete' => true
            ]),
            new Entity\IntegerField('ID_DEAL', [
                'required' => true
            ]),
            new Entity\DateField('DATE_CREATE'),
            new Entity\StringField(Dictionary::DEAL_USER_ACCOUNT_FIELD, [
                'required' => true
            ]),
            new Entity\StringField('DOWNLOAD_URL', [
                'required' => true
            ]),
            new Entity\StringField('PHONE', [
                'nullable' => true // Разрешаем NULL
            ]),
            new Entity\StringField('EMAIL', [
                'nullable' => true // Разрешаем NULL
            ]),
            new Entity\EnumField("SENDING", [
                    "values" => ['Y', 'N', 'D'],
                    "required" => true,
            ])
        );
    }

    public static function setSending(int $id) {
        static::update($id, ['SENDING' => 'D']);
    }

    public static function setSended(int $id) {
        static::update($id, ['SENDING' => 'Y']);
    }

    public static function setNotSended(int $id) {
        static::update($id, ['SENDING' => 'N']);
    }
}