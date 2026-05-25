<?php
/* -------------------------------------------------------------------------- */
/*          https://intranet.uralsbyt.ru/local/tools/stopzni/                 */
/*              @author [Danis Zaripov]                                       */
/*                                  @create date 2022-12-23 09:41:29          */
/* -------------------------------------------------------------------------- */
define("NO_KEEP_STATISTIC", true);
define("NOT_CHECK_PERMISSIONS", true);
$_SERVER["DOCUMENT_ROOT"] = "/home/bitrix/www";

require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

use \Bitrix\Main\Loader;
use \Bitrix\Crm\DealTable;

if (Loader::includeModule('crm')){

    $today=date('d.m.Y');
    $Minus90dnei= date('d.m.Y', strtotime($today. ' - 90 days'));
    // d($Minus90dnei);

    
    $arDeals=DealTable::getList([
        'order'=>['ID' => 'ASC'],
        'filter' => [
            '=CATEGORY_ID'=> 1,
            '!=UF_CRM_1620381200' => "",
            // значение для фильтрации формируется примерно так: $cat_filter[">"."PROPERTY_available"] = date("Y-m-d");
            '<UF_CRM_1620381200' => new \Bitrix\Main\Type\Date($Minus90danei),
            // TODO добавить в фильтр DATE_CREATE < 08.11.2022
            '<DATE_CREATE' => \Bitrix\Main\Type\DateTime::createFromUserTime('08.11.2022 00:00:00'),
        ],
        'select'=> [
            "ID",
            "TITLE",
            "DATE_CREATE",
            "UF_CRM_1620381200",
        ],
        'limit' => 2000
        ])->fetchAll();
        $deals=[];
        foreach($arDeals as $deal){
            
            Bitrix\Main\Loader::includeModule('bizproc'); 
            
            $DOCUMENT_ID = 'DEAL_'.$deal['ID'];
            
            $arBp=Bitrix\Bizproc\WorkflowInstanceTable::getList([
                
                "filter"=>["DOCUMENT_ID"=>$DOCUMENT_ID],
                
                // "select"=>["ID","STATE"]
                ])
                
                ->fetchAll();
                
                // d($DOCUMENT_ID);
                // d($arBp);
                $deals[$deal['ID']]=$deal;
                $deals[$deal['ID']]['BP']=$arBp['0'];
                $deals[$deal['ID']]['DOCUMENT_ID']=$DOCUMENT_ID;
                $WORKFLOW_ID = $deals[$deal['ID']]['BP']['ID'];
                $WORKFLOW_TEMPLATE_ID = $deals[$deal['ID']]['BP']['WORKFLOW_TEMPLATE_ID'];
                // d($WORKFLOW_ID);
                
                // TODO проверить ID шаблона процесса (501)
                if (isset($WORKFLOW_ID) && $WORKFLOW_TEMPLATE_ID !== "501"){
                    $arBpTasks=[];

                    $dbBpTasks = CBPTaskService::GetList(
                        ["ID" => "DESC"],
                        ['WORKFLOW_ID' => $WORKFLOW_ID,
                        "STATUS" =>"0"],
                        // false,
                        // false,
                        ["ID", "WORKFLOW_ID", "ACTIVITY", "ACTIVITY_NAME", "MODIFIED", "OVERDUE_DATE", "NAME", "DESCRIPTION", "PARAMETERS", "STATUS","USER_STATUS","USER_ID"]
                    );
                    while ($Task = $dbBpTasks->Fetch()){
                        $arBpTasks[]=$Task;
                    }
                    // CBPTaskService::GetList($arOrder = array("ID" => "DESC"), $arFilter = array(), $arGroupBy = false, $arNavStartParams = false, $arSelectFields = array())
                    // И сделайте ограничения в фильтре:
                    // USER_ID - идентификатор пользователя (кому назначеное задание)
                    // STATUS - статус задания
                    // DOCUMENT_ID - идентификатор документа по которому запущен БП
                    // MODULE_ID - идентификатор модуля для которого запущен БП
                    // ENTITY - код сущности для которой запущен БП
                    // WORKFLOW_TEMPLATE_ID - идентификатор шаблона бизнес-процесса (WORKFLOW_TEMPLATE_NAME - название шаблона бизнес-процесса)
                    $deals[$deal['ID']]['Tasks']=$arBpTasks;
                    
                    /* -------------------------------- Terminate ------------------------------- */
                    $TerminateDocId = array("crm", "CCrmDocumentDeal", $DOCUMENT_ID);
                    
                    $TerminateWorkFlow = CBPDocument::TerminateWorkflow(
                        $WORKFLOW_ID,
                        $TerminateDocId,
                        $TerminateError,
                        'Процесс завершён. Дата приёмки больше 90 дней.'
                    );
                    $deals[$deal['ID']]['TerminateWF']=$TerminateWorkFlow;
                    
                    /* ------------------------------ start выгода ------------------------------ */
                    $WORKFLOW_Template_ID = 558;  // 551 на B9
                    
                    $StartWorkFlow = CBPDocument::StartWorkflow(
                        $WORKFLOW_Template_ID,
                        $TerminateDocId,
                        array(),
                        $StartError,
                    );
                    $deals[$deal['ID']]['StartWF']=$StartWorkFlow;
                    
                 
                }
        }
    // d($deals);
    Print_r($deals);
}