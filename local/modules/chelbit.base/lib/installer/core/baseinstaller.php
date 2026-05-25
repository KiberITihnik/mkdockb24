<?php

namespace ChelBit\Base\Installer\Core;

use \ChelBit\Base\Installer\Core\Installable;
use \ChelBit\Base\Installer\Core\InstallerException;
use \Bitrix\Main\IO;

/**
 * Базовый установщик. Рекомендуется для наследования другими установщиками.
 */
abstract class BaseInstaller implements Installable
{
    /**
     * Режим, в котором работает установщик.
     * @var int
     */
    protected $installMode;

    /**
     * Цепочка callback-ов, которые будут выполнены
     * при установке/удалении.
     * @var array
     */
    protected $installCallbackChain;

    /**
     * Результаты выполнения callback-ов.
     * @var array
     */
    protected $installResults;

    /**
     * Результат выполнения самого установщика.
     * @var mixed
     */
    protected $result = null;

    /**
     * Установка.
     * Выполняет цепочку callback-ов, установленную в $installCallbackChain.
     * @return void
     */
    public function install() : void {
        $this->installMode = InstallMode::$install;
        $this->executeChain();
    }

    /**
     * Удаление.
     * Выполняет цепочку callback-ов, установленную в $installCallbackChain.
     * @return void
     */
    public function uninstall() : void {
        $this->installMode = InstallMode::$uninstall;
        $this->executeChain();
    }

    /**
     * Выполняет цепочку callback-ов, установленную в $installCallbackChain.
     * @return void
     */
    protected function executeChain() {
        if(empty($this->installCallbackChain))
            return;

        // Результаты выполнения callback-ов.
        $this->installResults = [...$this->getInstallResults(), $this->getResult()];

        // Выполняем цепочку callback-ов.
        foreach($this->installCallbackChain as $callback) {
            $callback = $callback->bindTo($this); // делаем так, чтобы callback
            // имел доступ к свойствам и методам этого объекта
            $result = call_user_func($callback, $this->getInstallResults(), $this->getInstallMethod()); // вызываем callback
            if($result === false)
                return; // если callback вернул false, выходим

            // Если callback вернул объект другого установщика, то
            // его тоже вызываем, передавая туда результаты.
            if($result instanceof BaseInstaller) {
                $result->setInstallResults($this->getInstallResults());
                call_user_func_array([$result, $this->getInstallMethod()], []);
                $result =  $result->getResult() ?: null;
            }

            // сохраняем результаты callback-ов
            $this->installResults[] = $result;
        }
    }

    /**
     * Добавляет callback в конец цепочки, который будет вызван после
     * выполнения предыдущих callback-ов.
     * @param callable $then Callback, который будет вызван после
     *                      выполнения предыдущих callback-ов.
     * @return $this
     */
    public function then(callable $then) {
        $this->appendElementToChain($then);

        return $this;
    }

    /**
     * Добавляет callback в конец цепочки, который будет вызван после
     * выполнения предыдущих callback-ов.
     * @param callable $element Callback, который будет вызван после
     *                          выполнения предыдущих callback-ов.
     */
    protected function appendElementToChain($element) {
        $this->installCallbackChain[] = $element;
    }

    /**
     * Вернет результат текущего установщика
     * @return mixed
     */
    public function getResult() {
        return $this->result;
    }

    /**
     * Вернет массив результатов выполнения callback-ов.
     * @return array
     */
    public function getInstallResults() {
        return $this->installResults ?: [];
    }

    /**
     * Установит результаты выполнения callback-ов.
     * @param array $installResults Массив результатов выполнения callback-ов.
     */
    public function setInstallResults(array $installResults) {
        $this->installResults = $installResults ?: [];
    }

    /**
     * Вернет строку, указывающую на то, является ли текущий процесс
     * установкой или удалением.
     * @return string
     */
    public function getInstallMethod(): string
    {
        return $this->installMode == InstallMode::$install ? 'install' : 'uninstall';
    }
}