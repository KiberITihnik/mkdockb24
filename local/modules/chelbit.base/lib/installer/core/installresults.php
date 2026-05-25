<?php

namespace ChelBit\Base\Installer\Core;

use ArrayAccess;
use ArrayObject;
use Countable;
use Iterator;

/**
 * @todo доделать
 * @deprecated
 */
class InstallResults implements Iterator, ArrayAccess, Countable
{
    protected array $container = [];
    protected int $position = 0;

    /**
     * @deprecated
     */
    public function __construct(array $container) {
        $this->container = $container;
    }

    public function current(): mixed
    {
        return $this->container[$this->position] ?? null;
    }

    public function next(): void
    {
        ++$this->position;
    }

    public function getPrevious() {
        return $this->position > 0 ? $this->container[$this->position - 1] : null;
    }

    public function getLast() {
        return end($this->container);
    }

    public function key(): mixed
    {
        return $this->position;
    }

    public function valid(): bool
    {
        return isset($this->array[$this->position]);
    }

    public function rewind(): void
    {
        $this->position = 0;
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->container[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->container[$offset] ?: null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if (is_null($offset)) {
            $this->container[] = $value;
        } else {
            $this->container[$offset] = $value;
        }
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->container[$offset]);
    }

    public function count(): int
    {
        return count($this->container);
    }
}