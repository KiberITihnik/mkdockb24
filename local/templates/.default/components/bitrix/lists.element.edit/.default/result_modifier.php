<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

global $USER;
$userId     = $USER->GetID();
$userGroups = $USER->GetUserGroup($userId);

if (in_array(74, $userGroups)) {
    $arResult['CAN_DELETE_ELEMENT'] = false;
}