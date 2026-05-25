<?php
require_once($_SERVER['DOCUMENT_ROOT']."/bitrix/modules/main/include/prolog_before.php");
CModule::IncludeModule("bizproc");

$documentId = array('crm', 'CCrmDocumentDeal', 'DEAL_'.$_POST['dealId']);

$user = new \CUser(false);
$workflows = array();
$states = CBPStateService::GetDocumentStates($documentId);
$userId = $user->GetID();
$userGroups = $user->GetUserGroupArray();
foreach ($states as $state)
{
    if (!CBPDocument::CanUserOperateDocument(
        CBPCanUserOperateOperation::ViewWorkflow,
        $userId,
        $documentId,
        array(
            "DocumentStates" => $states,
            "WorkflowId" => $state["ID"]
        )
    ))
    {
        continue;
    }

    $state['EVENTS'] = CBPDocument::GetAllowableEvents($userId, $userGroups, $state);
    $state['TASKS'] = CBPDocument::GetUserTasksForWorkflow($userId, $state["ID"]);
    $state['STATE_MODIFIED_FORMATTED'] = FormatDateFromDB($state["STATE_MODIFIED"]);

    $workflows[] = $state;
}
echo json_encode($workflows);