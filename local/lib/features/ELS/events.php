<?php
$eventManager = Bitrix\Main\EventManager::getInstance();

$eventManager->AddEventHandler("main", "OnEpilog", "crmDealPrincipals");

function crmDealPrincipals() {
    global $APPLICATION;
    if(stripos($APPLICATION->GetCurDir(), '/crm/deal/details/0/') !== false){
        $arJsConfig = array(
            'crmdealelsprincipals' => array(
                'js'  => '/local/js/crmdealelsprincipals.js',
                'css' => '/local/css/crmdealelsprincipals.css',
            )
        );
        foreach ($arJsConfig as $ext => $arExt) {
            \CJSCore::RegisterExt($ext, $arExt);
        }
        \CJSCore::Init(['crmdealelsprincipals']);
    }
}
