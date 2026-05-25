<?php
use Bitrix\Main\Application;
use \Bitrix\Crm\Service;
use \Bitrix\Crm\DealTable;
require_once($_SERVER['DOCUMENT_ROOT']."/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('bizproc');
Bitrix\Main\Loader::IncludeModule('crm');
$request = Application::getInstance()->getContext()->getRequest();
$dealId = $request->get('dealId');
if (!$dealId) {
    echo '';
    die;
}
$dealData = DealTable::getList([
    'filter' => ['ID' => $dealId],
    'select' => ['ID', 'CATEGORY_ID'],
])->fetch();
if ($dealData['CATEGORY_ID'] != 1) {
    echo '';
    die;
}
$documentId = array('crm', 'CCrmDocumentDeal', 'DEAL_'.$dealId);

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
header('Content-type: application/json');
echo json_encode($workflows);
die;