<?php

namespace ChelBit\Base\Installer\Core;

use Bitrix\Iblock\IblockTable;
use \Bitrix\Main\IO;

class UrlRewriteInstaller extends BaseInstaller
{
    /**
     * Устанавливает правила UrlRewrite
     * @param array $urlRewrite Массив правил для установки
     */
    public function __construct(
        protected readonly array $urlRewrite,
    )
    {

    }

    public function install(): void
    {
        $arUrlRewrite = [];

        if(!file_exists($_SERVER["DOCUMENT_ROOT"]."/urlrewrite.php"))
            return;

        include($_SERVER["DOCUMENT_ROOT"]."/urlrewrite.php");

        foreach ($this->urlRewrite as $arUrl) {
            if (!in_array($arUrl, $arUrlRewrite)) {
                \CUrlRewriter::Add($arUrl);
            }
        }

        parent::install();
    }

    public function uninstall(): void
    {
        parent::uninstall();
    }
}