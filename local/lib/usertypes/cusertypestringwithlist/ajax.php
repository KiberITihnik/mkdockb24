<?php

use Local\UserTypes\CUserTypeStringWithList;

define('NO_KEEP_STATISTIC', 'Y');
define('NO_AGENT_STATISTIC', 'Y');
define('NO_AGENT_CHECK', true);
define('PUBLIC_AJAX_MODE', true);
define('DisableEventsCheck', true);

require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

if (!check_bitrix_sessid() || $_SERVER['REQUEST_METHOD'] !== 'POST')
{
    die();
}


global $APPLICATION;
$APPLICATION->ShowAjaxHead();

function __CustomEndJsonResponse($result)
{
    global $APPLICATION;
    $APPLICATION->RestartBuffer();
    Header('Content-Type: text/html; charset='.LANG_CHARSET);

    if(!empty($result))
    {
        echo \Bitrix\Main\Web\Json::encode($result);
    }

    require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/epilog_after.php');
    die();
}


if ($_REQUEST['action'] === 'getIBlockEnumsList')
{
    $result = CUserTypeStringWithList::getIBlockEnumsList(htmlspecialcharsbx($_REQUEST['iBlockId']));
    __CustomEndJsonResponse($result);
}

die();

