<?php

define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);

$TOKEN_KEY     = 'bovid';
$TOKEN_VALUE   = 'jhYsk7KbzwWkdw58CWwO';
$token = htmlspecialchars($_REQUEST[$TOKEN_KEY]);

$isAuth = (isset($token) && $token === $TOKEN_VALUE);
if (!$isAuth) die('Not authorized user!');
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
global $USER;
$userId = '3873';                           // bovid
$USER->Authorize($userId);
$APPLICATION->IncludeComponent("ues:bovidslider", ".default", array());
$USER->Logout();