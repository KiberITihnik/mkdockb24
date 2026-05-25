<?php
use TaskDeadline;
require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
$TaskChange = new TaskDeadline\TaskChange();

$arTask = [
    'dealID'=>$_GET['dealID'],
    'IDtask'=>$_GET['IDtask'],
    'DEADLINE'=>$_GET['OLDdeadline'],
];
if(isset($arTask['dealID'])){
    $TaskChange::OnBeforeTaskUpdateChangeDeadline($arTask);
}
