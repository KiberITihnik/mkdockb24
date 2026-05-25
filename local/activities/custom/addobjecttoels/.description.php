<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

$arActivityDescription = array(
    "NAME" => "Добавить объект в ЕЛС (СП)",
    "DESCRIPTION" => "Действие связывает объект и все входящие в него обращения с ЕЛС (СП).",
    "TYPE" => "activity",
    "CLASS" => "AddObjectToELS",
    "JSCLASS" => "BizProcActivity",
    "CATEGORY" => array(
        "ID" => "other"
    )
);