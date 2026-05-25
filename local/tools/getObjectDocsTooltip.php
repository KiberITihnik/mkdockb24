<?php
use Bitrix\Main\Application;

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('iblock');

$request = Application::getInstance()->getContext()->getRequest();
$post = $request->getPostList();

header('Content-type: application/json');

if ((int)$post->get('elsId')) {
    \Bitrix\Main\Loader::includeModule('crm');
    $factoryCompany = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Company);

    $itemCompany = $factoryCompany->getItems([
        'filter' => [
            'PARENT_ID_136' => (int)$post->get('elsId'),
            'UF_NEED_REQUEST_DOCS' => 1
        ],
        'select' => ['ID'],
        'limit' => 1
    ])[0];

    $json = ['isTooltip' => !empty($itemCompany)];

    if ($json['isTooltip']) {
        $json['popupContent'] = getNeedRequestTooltip();
    }
} else {
    $json = [
        'tooltip' => [
            'tooltipMarkup' => getNeedRequestTooltip()
        ]
    ];
}

echo json_encode($json);