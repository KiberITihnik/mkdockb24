<?php

namespace ChelBit\Base\Installer\Core;

/**
 * Базовый класс для классов-обработчиков событий
 */
abstract class ModuleEventHandler {
    protected string $targetModuleId;

    public function getModuleId(): string
    {
        return $this->targetModuleId;
    }

    public function getEventHandlers() : array {
        return array_diff(get_class_methods($this), get_class_methods(ModuleEventHandler::class));
    }
}