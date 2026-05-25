<?php
use Bitrix\Main\Context;
use Bitrix\Main\Web\Json;

define('NO_KEEP_STATISTIC', 'Y');
define('NO_AGENT_STATISTIC', 'Y');
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

if (check_bitrix_sessid()) {
    $result = [];
    $request = Context::getCurrent()->getRequest();
    $action = $request->get('action');
    $componentData = $request->get('data') ?: [];
    $parts = explode('.', $action);
    $method = array_pop($parts);
    $class = implode('\\', $parts);
    try {
        if (class_exists($class) && is_callable([$class, $method])) {
            $result = call_user_func_array([$class, $method], $componentData);
        } else {
            $result['ERROR'] = 'Метод или класс не найден';
        }
    } catch (Exception $e) {
        $result['ERROR'] = $e->getMessage();
    }

    $GLOBALS['APPLICATION']->RestartBuffer();
    Header('Content-Type: application/json; charset=' . LANG_CHARSET);
    $jsonOptions = JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE;

    echo Json::encode($result, $jsonOptions);
    if (!defined('PUBLIC_AJAX_MODE')) {
        define('PUBLIC_AJAX_MODE', true);
    }
    require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php');
    die();
}
