<?php

namespace ChelBit\Base\Installer\Core;

use \ChelBit\Base\Installer\Core\InstallerException;
use \Bitrix\Main\IO;
use \ChelBit\Base\Installer\Core\Installable;

class InstallChain implements Installable
{
    protected $installMode;
    protected $chain;

    public function __construct(Installable|null $baseInstallable) {
        if($baseInstallable)
            $this->appendElementToChain($baseInstallable);
    }

    public function install() {
        // TODO: Implement install() method.
    }

    public function uninstall()
    {
        // TODO: Implement uninstall() method.
    }

    public function then(Installable|callable $then) {
        $this->appendElementToChain($then);
    }

    protected function appendElementToChain($element) {
        $this->chain[] = $element;
    }

}