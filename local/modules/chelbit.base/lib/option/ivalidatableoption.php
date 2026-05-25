<?php

namespace ChelBit\Base\Option;

interface IValidatableOption
{
    public function validate(mixed $value = null): bool;
    public function getValidationErrors() : ?array;
}