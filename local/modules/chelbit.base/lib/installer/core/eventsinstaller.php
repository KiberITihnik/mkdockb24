<?php

namespace ChelBit\Base\Installer\Core;

use Bitrix\Main\EventManager;
use \ChelBit\Base\Installer\Core\ModuleEventHandler;
use \ChelBit\Base\Installer\Core\Installable;

class EventsInstaller extends BaseInstaller
{
    private array $classes;

    protected $methods = [];

    protected $compatibleMethods = [];

    /**
     * Регистрирует обработчики событий из папки
     * @param string $moduleId ID модуля
     * @param string $namespace Пространство имён, в котором содержатся классы событий
     * @param string $eventsDir Папка, в которой расположены классы событий
     * @param bool $compatible Использовать compatible метод для регистрации обрабочтиков
     */
    public function __construct(
        protected readonly string $moduleId,
        protected readonly string $namespace,
        protected readonly string $eventsDir,
        protected readonly bool $compatible = false,
    )
    {
        $this->classes = $this->getClasses();

        $this->methods = [
            InstallMode::$installMethod => 'registerEventHandler',
            InstallMode::$uninstallMethod => 'unRegisterEventHandler',
        ];

        $this->compatibleMethods = [
            InstallMode::$installMethod => 'registerEventHandlerCompatible',
            InstallMode::$uninstallMethod => 'unRegisterEventHandler',
        ];
    }

    public function install(): void
    {
        $this->installMode = InstallMode::$install;
        $this->manageClasses();
        parent::install();
    }

    public function uninstall(): void
    {
        $this->installMode = InstallMode::$uninstall;
        $this->manageClasses();
        parent::uninstall();
    }

    private function getClasses(): array
    {
        return array_map(
            fn($path) => str_replace('.php', '', basename($path)),
            glob($this->eventsDir . '/*.php')
        );
    }

    private function manageClasses(): void
    {
        $managerMethod = $this->getManagerMethod() ?: throw new InstallerException("Event manager method isn't set");

        foreach ($this->classes as $classname) {
            $namespace = $this->namespace . '\\Events\\';

            $class = $namespace . $classname;
            $class = new $class();

            if (!$class instanceof ModuleEventHandler) {
                // TODO log as error
                continue;
            }

            $eventModuleId = $class->getModuleId();
            if(empty($eventModuleId))
                continue;
            foreach ($class->getEventHandlers() as $event) {
                EventManager::getInstance()->$managerMethod(
                    $eventModuleId,
                    $event,
                    $this->moduleId,
                    $class::class,
                    $event
                );
            }
        }
    }

    public function getManagerMethod() : string|null {
        return $this->compatible ? $this->compatibleMethods[$this->getInstallMethod()] : $this->methods[$this->getInstallMethod()];
    }
}