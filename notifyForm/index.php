<?php
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetTitle("Форма уведомления");

$APPLICATION->IncludeComponent("ues:notifyForm", ".default", array());

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");
?>
