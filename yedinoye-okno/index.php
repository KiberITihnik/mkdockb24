<?php require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");?>

<?php $APPLICATION->IncludeComponent('ues:single_window.registration_form', '');?>

<?php \CMain::FinalActions();?>