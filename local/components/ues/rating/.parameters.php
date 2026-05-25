<?php

use Bitrix\Main\Loader;

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}
/** @var array $arCurrentValues */
Loader::includeModule('iblock');

$arComponentParameters = [
    "PARAMETERS" => [
        "VARIABLE_ALIASES" => [//псевдоимена
            "EXPORT_RATING_SUMMARY" => [
                "NAME" => 'Символьный код элемента',
            ],
            "EXPORT_RATING" => [
                "NAME" => 'Символьный код раздела',
            ],
        ],
        "SEF_MODE" => [//Вкл/выкл режим ЧПУ. Каждый дочерний элемент - это шаблон, на котором подключаются простые компоненты.
            "export_rating" => [
                "NAME" => 'Страница раздела',
                "DEFAULT" => "#EXPORT_RATING#/",
                "VARIABLES" => [
                    "SECTION_ID",
                    "EXPORT_RATING",
                    "EXPORT_RATING_PATH",
                ],
            ],
            "export_rating_summary" => [
                "NAME" => 'Детальная страница',
                "DEFAULT" => "#EXPORT_RATING#/#EXPORT_RATING_SUMMARY#/",
                "VARIABLES" => [
                    "ELEMENT_ID",
                    "EXPORT_RATING_SUMMARY",
                    "SECTION_ID",
                    "EXPORT_RATING",
                    "EXPORT_RATING_PATH",
                ]
            ]
        ]
    ]
];
//Настройки для 404.
CIBlockParameters::Add404Settings($arComponentParameters, []);