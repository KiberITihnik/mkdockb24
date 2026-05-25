<?php

namespace ChelBit\TaskDocTemplates\Events;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Page\Asset;
use ChelBit\Base\Installer\Core\ModuleEventHandler;
use ChelBit\Base\Helper;

class Main extends ModuleEventHandler
{
    protected string $targetModuleId = 'main';

    public static function OnBeforeEndBufferContent(): void
    {
        \Bitrix\Main\UI\Extension::load('documentgenerator.selector');
        \Bitrix\Main\UI\Extension::load('chelbit.taskdoc');
    }

}
