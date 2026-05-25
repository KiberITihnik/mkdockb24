<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

$arActivityDescription = [
    "NAME" => 'Плановая дата исполнения по стадии',
    "DESCRIPTION" => '',
    "TYPE" => "activity",
    "CLASS" => "PlanDataYmsh",
    "JSCLASS" => "BizProcActivity",
    "CATEGORY" => [
        "ID" => "other",
    ],
    "RETURN" => [
        "data" => [
            "NAME" => 'Плановая дата исполнения по стадии',
            "TYPE" => "string",
        ],
    ],
];