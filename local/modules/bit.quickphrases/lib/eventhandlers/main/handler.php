<?php
declare(strict_types=1);

namespace BIT\QuickPhrases\EventHandlers\Main;

use Bit\QuickPhrases\Helpers\UrlHelper;

/**
 * Класс для обработки событий модуля Main
 */
class Handler
{
    /**
     * Подключение js расширения
     */
    public static function initJSExtenstions()
    {
        if (UrlHelper::urlContainsPath('/tasks/task/view/')) {
            \CUtil::InitJSCore('quickphrases');
        }
    }
}
