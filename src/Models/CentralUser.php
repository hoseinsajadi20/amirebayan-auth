<?php

namespace AmirBayan\Auth\Models;

use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Auth\Authenticatable;
use JsonSerializable;

class CentralUser implements AuthenticatableContract, Arrayable, JsonSerializable
{
    use Authenticatable;

    public function __construct(protected array $attributes = []) {}

    public function __get(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    public function __isset(string $key): bool
    {
        return isset($this->attributes[$key]);
    }

    public function getAttribute(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    public function toArray(): array
    {
        return $this->attributes;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
