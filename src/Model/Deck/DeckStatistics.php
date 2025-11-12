<?php

declare(strict_types=1);

namespace App\Model\Deck;

class DeckStatistics
{
    public function __construct(
        public readonly int $newCardCount,
        public readonly int $dueCardCount,
    ) {
    }
}
