<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

$arActivityDescription = [
    "NAME" => 'Отправить комментарий в задачу',
    "DESCRIPTION" => '',
    "TYPE" => "activity",
    "CLASS" => "SendCommentToTask",
    "JSCLASS" => "BizProcActivity",
    "CATEGORY" => [
        "ID" => "other",
    ],
];