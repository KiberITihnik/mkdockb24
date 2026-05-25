<?php

namespace ChelBit\CryptoIntegration\Events;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Page\Asset;
use ChelBit\Base\Installer\Core\ModuleEventHandler;
use ChelBit\Base\Helper;

class Main extends ModuleEventHandler
{
    protected string $targetModuleId = 'main';

    public static function OnBeforeEndBufferContent(): void
    {
        global $APPLICATION;
        $currentPage = $APPLICATION->GetCurPage();

        if (preg_match('#^/company/personal/user/\d+/tasks/task/view/\d+/?#', $currentPage)) {
            \Bitrix\Main\UI\Extension::load('chelbit.cryptointegration');
        }
    }

}
