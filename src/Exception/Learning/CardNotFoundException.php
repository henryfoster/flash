<?php

declare(strict_types=1);

namespace App\Exception\Learning;

use RuntimeException;

class CardNotFoundException extends RuntimeException
{
    public static function withId(int $cardId): self
    {
        return new self("Card with ID {$cardId} not found in learning session");
    }

    public static function inSession(): self
    {
        return new self('No card found in current learning session');
    }
}
