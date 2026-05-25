<?php

namespace ChelBit\Base\Option;

use \Bitrix\Main\Config\Option;
use \Bitrix\Main\SystemException;
use Closure;
use ValidateException;

abstract class BaseOption implements IOption, IDefaultOption, IValidatableOption {

    /**
     * @var callable[]|Closure[]
     */
    protected array $validationMethods = [];

    /**
     * @var string[]
     */
    protected array $validationErrors = [];
    protected const TYPE_ERROR = 'TYPE_ERROR';
    final public function __construct(
        protected readonly string $id,
        array $parameters = [],
        protected mixed $defaultValue = null,
    ) {
        $this->setParameters($parameters);
    }
    /**
     * Возвращает значение по умолчанию
     * @return mixed
     */
    public function getDefaultValue()
    {
        return $this->defaultValue;
    }

    /**
     * Возвращает значение опции
     * @param string $moduleId
     * @param string $defaultValue
     * @param string $siteId
     * @return mixed
     */
    public function getValue(string $moduleId, string $defaultValue = null, string $siteId = '')
    {
        return Option::get($moduleId, $this->id, $defaultValue ?: $this->defaultValue, $siteId);
    }

    /**
     * Устанавливает значение опции
     * @param string $moduleId
     * @param mixed $value
     * @param string $siteId
     * @return bool
     */
    public function setValue(string $moduleId, mixed $value = null, string $siteId = '') : bool
    {
        return $this->validate($value) ? Option::set($moduleId, $this->id, $value, $siteId) || true : false;
    }

    /**
     * Устанавливает параметры опции
     * @param array $parameters
     */
    public function setParameters(array $parameters) {
        foreach($parameters as $paramKey => $paramValue) {
            if(!isset($this->$paramKey)) {
                continue;
            }
            $this->$paramKey = $paramValue;
        }
    }

    /**
     * Валидирует значение
     * @param mixed $value
     * @return bool
     */
    public function validate(mixed $value = null): bool {
        $this->validationErrors = [];

        foreach($this->validationMethods as $validationMethod) {
            try {
                if (!is_callable($validationMethod))
                    throw new SystemException("Validation method isn't of type callable");

                $validationMethod = $validationMethod->bindTo($this);
                call_user_func($validationMethod, $value);
            } catch (ValidateException $e){
                $this->validationErrors[] = $e;
                if($e->isCritical())
                    return false;
            }
        }

        return empty($this->validationErrors);
    }

    /**
     * Добавляет метод валидации
     * @param callable ...$validationMethod
     */
    public function addValidationMethod(callable ...$validationMethod) {
        $this->validationMethods[] = $validationMethod;
    }

    /**
     * Устанавливает методы валидации
     * @param array $validationMethods
     */
    public function setValidationMethods(array $validationMethods) {
        foreach($validationMethods as $validationMethod) {
            if (!is_callable($validationMethod))
                throw new SystemException("Validation method isn't of type callable");
        }
        $this->validationMethods = $validationMethods;
    }

    /**
     * Возвращает методы валидации
     * @return array
     */
    public function getValidationMethods(): array {
        return $this->validationMethods ?: [];
    }

    /**
     * Возвращает ошибки валидации
     * @return array
     */
    public function getValidationErrors(): ?array {
        return $this->validationErrors ?: [];
    }
}