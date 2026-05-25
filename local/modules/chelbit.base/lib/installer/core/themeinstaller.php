<?php

namespace ChelBit\Base\Installer\Core;

use \Bitrix\Intranet\Integration\Templates\Bitrix24;

class ThemeInstaller extends BaseInstaller
{
    protected Bitrix24\ThemePicker $themePicker;

    /**
     * @param string $templateId ID шаблона сайта, к которому применится тема
     * @param string $siteId ID сайта, к которому применится темя
     * @param string $themeId ID темы
     */
    public function __construct(
        protected readonly string $templateId,
        protected readonly string $siteId,
        protected readonly string $themeId,
    )
    {

    }

    protected function getThemePicker() {
        return !empty($this->themePicker) ? $this->themePicker : $this->themePicker = new Bitrix24\ThemePicker(
            $this->templateId,
            $this->siteId,
            0,
            Bitrix24\ThemePicker::ENTITY_TYPE_USER,
            1
        );
    }

    public function install(): void
    {
        $themePicker = $this->getThemePicker();

        $themePicker->setCurrentThemeId($this->themeId);
        $themePicker->setDefaultTheme($this->themeId);
        parent::install();
    }

    public function uninstall(): void
    {
        parent::uninstall();
    }
}