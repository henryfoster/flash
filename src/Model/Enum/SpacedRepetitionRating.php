<?php

declare(strict_types=1);

namespace App\Model\Enum;

enum SpacedRepetitionRating: int
{
    case AGAIN = 0;
    case HARD = 3;
    case GOOD = 4;
    case EASY = 5;

    public function getDescription(): string
    {
        return match ($this) {
            self::AGAIN => 'Again - Complete blackout or incorrect response',
            self::HARD => 'Hard - Correct response, but required significant effort',
            self::GOOD => 'Good - Correct response after some hesitation',
            self::EASY => 'Easy - Correct response with perfect recall',
        };
    }

    public function getInsertPositionForPowerLearning(int $totalCards): int
    {
        return match ($this) {
            self::AGAIN => (int) ($totalCards / 4),
            self::HARD => (int) ($totalCards / 2),
            self::GOOD => (int) ($totalCards / 4 * 3),
            self::EASY => -1,
        };
    }

    public function getKey(): string
    {
        return strtolower($this->name);
    }

    public function getValue(): int
    {
        return match ($this) {
            self::AGAIN => 0,
            self::HARD => 3,
            self::GOOD => 4,
            self::EASY => 5,
        };
    }
}
