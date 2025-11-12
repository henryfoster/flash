<?php

declare(strict_types=1);

namespace App\Service\Learning\SessionStorage;

interface StorageInterface
{
    public function store(string $key, mixed $value): void;

    public function retrieve(string $key, mixed $default = null): mixed;

    public function delete(string $key): void;
}
