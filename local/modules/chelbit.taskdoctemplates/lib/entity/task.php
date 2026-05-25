<?php

namespace ChelBit\TaskDocTemplates\Entity;

use Bitrix\Tasks\TaskTable;

class Task
{

    public static function getDataClass(): string
    {
        return TaskTable::class;
    }


    public static function getFieldsSettings(): array
    {

        // array not full
        $info = [
            'ID' => [
                'TYPE' => 'integer',
            ],
            'TITLE' => [
                'TYPE' => 'string',
            ],
            'DESCRIPTION' =>[
                'TYPE' => 'string',
            ],
            'RESPONSIBLE' => [
                'TYPE' => 'user',
            ],
            'UF_CRM_TASK' => [
                'TYPE' => 'array',
            ],
        ];

        return $info;
    }




}
