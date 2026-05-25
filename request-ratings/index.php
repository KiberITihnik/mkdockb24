<?php

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php");
?>
<?php
$APPLICATION->IncludeComponent(
    "bit:grade.list",
    "",
    []
);

?>
<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>
