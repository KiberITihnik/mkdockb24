<?php

namespace Local\Tools\Extension;

use Bitrix\Main\Loader;
use Bitrix\Main\Page\Asset;
use Bitrix\Main\UI\Extension;

class ExtensionManager
{
    /**
     * @return void
     * @throws \Bitrix\Main\LoaderException
     */
    public static function includeAssets()
    {
        $request = \Bitrix\Main\Context::getCurrent()->getRequest();
        $entityEngine = new \CComponentEngine();
        $entityUrlTemplates = [
            "detail" => "#type#/details/#element_id#/"
        ];

        $page = $entityEngine->guessComponentPath(
            "/crm/",
            $entityUrlTemplates,
            $variables
        );

        $requestURL = $request->getRequestedPage();
        Loader::includeModule("crm");

        if (($variables['type'] == 'deal' && $page == 'detail')
            || ($requestURL == "/bitrix/components/bitrix/crm.activity.planner/slider.php"
            && $request->getQuery("ajax_action") == "ACTIVITY_EDIT"
            && $request->getQuery("OWNER_TYPE") == \CCrmOwnerType::DealName)) {
            Extension::load('bit.extended-mail-form');
            $script = '<script>
                    BX.MailActivityType = ' . \CCrmActivityType::Email . ';
                </script>';
            Asset::getInstance()->addString($script);
        }
    }
}