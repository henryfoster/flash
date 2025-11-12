<?php

declare(strict_types=1);

namespace App\Model;

enum DeckType: string
{
    case PRACTICE = 'practice';
    case CODING = 'coding';
    case PC = 'pc';
    case REGULAR = 'regular';

    public static function fromDeckName(string $deckName): self
    {
        if (preg_match('/\[(?:pc)\]/i', $deckName)) {
            return self::PC;
        }

        if (preg_match('/\[(?:coding)\]/i', $deckName)) {
            return self::CODING;
        }

        if (preg_match('/\[(?:practice)\]/i', $deckName)) {
            return self::PRACTICE;
        }

        return self::REGULAR;
    }

    public function isPracticeType(): bool
    {
        return match($this) {
            self::PRACTICE, self::CODING, self::PC => true,
            self::REGULAR => false,
        };
    }
}
