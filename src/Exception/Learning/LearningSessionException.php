<?php

declare(strict_types=1);

namespace App\Exception\Learning;

use RuntimeException;

class LearningSessionException extends RuntimeException
{
    public static function sessionNotFound(): self
    {
        return new self('Learning session is not defined. Please start a new session.');
    }
}
