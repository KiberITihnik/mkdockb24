<?php
define("NO_KEEP_STATISTIC", true);
define("NOT_CHECK_PERMISSIONS", true);
$_SERVER["DOCUMENT_ROOT"] = "/home/bitrix/www";
require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");


$iblockProvider = new \CIBlockElement(false);
$filter = [
    "IBLOCK_ID" => 3,
    "<=DATE_ACTIVE_FROM" => date('d.m.Y',time()),
    ">=DATE_ACTIVE_TO"   => date('d.m.Y',time())
];
$results = $iblockProvider->GetList(array('ID'=>'DESC'), $filter, false, false, array('ID','IBLOCK_ID','PROPERTY_1','ACTIVE_TO','ACTIVE_FROM'));
while($result = $results->GetNext()){
    $res[] = $result;
}
CModule::IncludeModule('tasks');
foreach($res as $key => $value){
    $tasks = [];
    $taskProvider = new CTasks(false);
    $taskDB = $taskProvider->GetList(['ID'=>'DESC'],['RESPONSIBLE_ID' => $value['PROPERTY_1_VALUE'],'!STATUS'=>'5'],['AUDITOR']);
    $changeUser = CUser::GetByID($value['PROPERTY_1_VALUE'])->Fetch()['UF_REPLACEMENT_USER'];
    $date = new DateTime();
    $date->setTimestamp(strtotime($value['ACTIVE_TO'])+86400);
    $agentStartDate = $date->format('d.m.Y H:i:s');
    while($task = $taskDB->GetNext()){
        $tasks[] = $task;
    }    if(!empty($tasks)){
        if($changeUser !== NULL){
            foreach($tasks as $task){
                $taskProvider->Update($task['ID'], ['RESPONSIBLE_ID' => $changeUser ],array('USER_ID' => 3073));
                CAgent::AddAgent("transferTaskToOwner({$task['ID']},{$value['PROPERTY_1_VALUE']});","","Y",0,"","Y",$agentStartDate,30);
            }
        }
    }
    if($changeUser !== NULL){
        if(CModule::IncludeModule('bizproc')){
            $bpTaskService = new CBPAllTaskService(false);
            $result = $bpTaskService->GetList(['ID'=>'DESC'],[
                'USER_ID' => $value['PROPERTY_1_VALUE'],
                'STATUS' => '0'
            ]);
            while($bpTask = $result->Fetch()){
                CBPDocument::delegateTasks($value['PROPERTY_1_VALUE'],$changeUser,$bpTask['ID'],$errors);
                CAgent::AddAgent("checkBPTask({$bpTask['ID']},{$changeUser},{$value['PROPERTY_1_VALUE']});","","Y",0,"","Y",$agentStartDate,30);
            }
        }
    }
}
