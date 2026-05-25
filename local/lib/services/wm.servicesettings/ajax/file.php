<?php
require_once($_SERVER['DOCUMENT_ROOT']. "/bitrix/modules/main/include/prolog_before.php");



$path = CFile::GetPath($_REQUEST['ID']);
echo $path;
//echo "<pre>"; print_r($path); echo "</pre>";