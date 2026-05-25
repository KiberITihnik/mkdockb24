<?php

namespace ChelBit\Base\Installer\Core;

use Bitrix\Main\GroupTable;

/**
 * Установщик с произвольными методами установки и удаления
 */
class CustomInstaller extends BaseInstaller
{
    protected $installCallable;
    protected $uninstallCallable;

    /**
     * @param callable|null $installCallable Метод, который выполнится при установке
     * @param callable|null $uninstallCallable Метод, который выполнится при удалении
     */
    public function __construct(
        callable $installCallable = null,
        callable $uninstallCallable = null,
    ) {
        $this->setInstallCallable(is_callable($installCallable) ? $installCallable : function(){});
        $this->setUninstallCallable(is_callable($uninstallCallable) ? $uninstallCallable : function(){});
    }


    public function install(): void {
        $this->result = call_user_func($this->getInstallCallable());
        parent::install();
    }

    public function uninstall(): void {
        $this->result = call_user_func($this->getUninstallCallable());
        parent::uninstall();
    }

    public function getInstallCallable() : callable {
        return $this->installCallable;
    }

    public function getUninstallCallable() : callable {
        return $this->uninstallCallable;
    }

    public function setInstallCallable(callable $callable): void {
        $this->installCallable = $callable;
    }

    public function setUninstallCallable(callable $callable): void {
        $this->uninstallCallable = $callable;
    }

}