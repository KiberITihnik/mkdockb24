<?php
function taskVSdeal($iddeal){
    if(CModule::IncludeModule("tasks")){

        $autorId = 3073;

        $arSelect = array(
            "ID",
            "TITLE",
            "DATE_START",
            "DEADLINE",
            "CREATED_DATE",
            "CLOSED_DATE",
            "RESPONSIBLE_ID",
            "UF_*"
        );
        $arFilterTask = array("UF_CRM_TASK" => "D_".$iddeal, "CHECK_PERMISSIONS"=>"N");
        $res =  CTasks::GetList(
            Array("ID" => "ASC"),
            $arFilterTask, //"D_".$idDeal ,
            $arSelect,
            array("USER_ID" => $autorId)
        );
        $idDeal=[];
        //   baclogger($res, '$res$res 168');
        while ($arTask = $res->GetNext()) {

            $idDeal = $arTask;
        }

        //  baclogger($idDeal, '$idDeal ==========');
        if(isset($idDeal['UF_CRM_TASK'][0])){
            return $idDeal;
        }else{
            return 'DEAL';
        }
    }
}

function baclogger($arResIblock, $nameLog=null){
    $log = "\n------------------------\n";
    $log .= print_r($arResIblock, 1);
    $log .= "\n------------------------\n";
    file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/baclogger.log', date('d.m.Y H:i:s').' - '.$nameLog.' = '.$log,
        FILE_APPEND);
}
