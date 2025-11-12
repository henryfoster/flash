<?php

declare(strict_types=1);

namespace App\Service\Files;

use Stringable;
use Exception;
use Throwable;

class FileUploaderException extends Exception
{
    /**
     * @param list<string|Stringable> $validationErrors
     */
    public function __construct(private array $validationErrors, int $code = 0, ?Throwable $previous = null)
    {
        $this->validationErrors = $validationErrors;
        parent::__construct('File upload validation failed', $code, $previous);
    }

    /**
     * @return string[]|Stringable[]
     */
    public function getValidationErrors(): array
    {
        return $this->validationErrors;
    }
}
