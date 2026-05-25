<?php
use Bitrix\Main\Application;

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('tasks');

$request = Application::getInstance()->getContext()->getRequest();
$post = $request->getPostList()->toArray();

$obTask = new CTasks;
$obTask->Update(
    $post['taskId'],
    $post['fields'],
    array('USER_ID' => 1)
);