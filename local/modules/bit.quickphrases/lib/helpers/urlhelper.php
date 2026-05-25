<?php
declare(strict_types=1);

namespace Bit\QuickPhrases\Helpers;

use Bitrix\Main\Context;

class UrlHelper
{
    /**
     * Проверка наличия пути в url
     * 
     * @param string $searchPath искомая строка
     * @return bool
     */
    public static function urlContainsPath(string $searchPath): bool
    {
        $currentUrl = Context::getCurrent()->getRequest()->getRequestUri();
        return (strpos($currentUrl, $searchPath) !== false) ? true : false;
    }
}