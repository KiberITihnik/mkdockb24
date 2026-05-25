<?php

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

/*if(CModule::IncludeModule('tasks') && $_REQUEST['taskID']){
    $taskProvider = new CTasks(false);
    $task = $taskProvider->GetById($_REQUEST['taskID'])->Fetch();
    $userProvider = new CUser(false);
    $currentID = CUser::GetID();
    if($task['RESPONSIBLE_ID'] == $currentID || $task['CREATED_BY'] == $currentID || $userProvider->isAdmin()){
        echo json_encode(['hide' => false]);
    }else{
        echo json_encode(['hide' => true]);
    }
}*/

use Bitrix\Tasks\Internals\TaskTable;

if (!Bitrix\Main\Loader::includeModule('tasks') && $_REQUEST['taskID']) die();

$taskTableResult = TaskTable::getById($_REQUEST['taskID'])->Fetch();
$userProvider = new CUser();
$currentID = $userProvider->GetID();
if ($taskTableResult['RESPONSIBLE_ID'] == $currentID || $taskTableResult['CREATED_BY'] == $currentID || $userProvider->isAdmin()) {
    echo json_encode(['hide' => false]);
} else {
    echo json_encode(['hide' => true]);
}