<?php

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php");
?>
<?php
$APPLICATION->IncludeComponent(
    "ues:face.to.face.service.report.ul",
    "",
    []
);

?>
<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>
