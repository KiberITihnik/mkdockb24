<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
$APPLICATION->IncludeComponent("bitrix:ui.tile.selector", ".default",[
    "ID" => "delegate-user",
    "INPUT_NAME" => "delegate-user",
    "BUTTON_SELECT_CAPTION" => "Делегировать ЗНИ",
    "LIST" => [],
], false);