<?php
use Local\Services\Histori_deal\HistoriDeal;
require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

$histori = new HistoriDeal();
$object = $_REQUEST['object'];
if(isset($object)){
    $histori::HistoriDealList($object);
}