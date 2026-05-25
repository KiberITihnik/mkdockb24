<?php
use Bitrix\Main\Application;

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('crm');

$request = Application::getInstance()->getContext()->getRequest();
$post = $request->getPostList()->toArray();

$res = CCrmDeal::GetListEx([], ['ID' => $post['id']], false, false, ['*', 'UF_CRM_1615483178917', 'UF_CRM_1618320132521']);
if($row = $res->Fetch()){
    $result = $row;
}

header('Content-type: application/json');
echo json_encode($result);
die();