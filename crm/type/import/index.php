<?php
require($_SERVER['DOCUMENT_ROOT'].'/bitrix/header.php');
/** @var \CAllMain $APPLICATION */

$APPLICATION->includeComponent(
    'bitrix:ui.sidepanel.wrapper',
    '',
    [
        'POPUP_COMPONENT_NAME' => 'ues:operjournal.import',
        'POPUP_COMPONENT_TEMPLATE_NAME' => '',

        'POPUP_COMPONENT_PARAMS' => [
             'IFRAME' => true
        ],
        'PLAIN_VIEW' => true,
        "USE_PADDING" => true,
    ]
);
require($_SERVER['DOCUMENT_ROOT'].'/bitrix/footer.php');