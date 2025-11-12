<?php

declare(strict_types=1);

namespace App\Exception\Infrastructure;

use RuntimeException;

class StorageException extends RuntimeException
{
    public static function noRequestFound(): self
    {
        return new self('No HTTP request found for storage provider');
    }

    public static function noSuitableProviderFound(): self
    {
        return new self('No suitable storage provider found for current request');
    }
}
