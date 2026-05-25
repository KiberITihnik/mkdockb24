<?php

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Loader;

if (!Loader::IncludeModule('crm')) {
    return false;
}

$arComponentParameters = [
    'PARAMETERS' => [
        'CACHE_TIME' => array(
            'DEFAULT' => 3600
        ),
    ]
];