<?php

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Localization\Loc;

$arComponentDescription = [
    "NAME" => Loc::getMessage("COMPONENT_NAME"),
    "DESCRIPTION" => Loc::getMessage("COMPONENT_DESCRIPTION"),
    "PATH" => [
        "ID" => "face.to.face.service.report.ul",
        "NAME" => Loc::getMessage("COMPONENT_ITEM_NAME"),
        "SORT" => 10,
    ],
    'CACHE_PATH' => 'Y'
];