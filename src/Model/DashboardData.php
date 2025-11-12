<?php

declare(strict_types=1);

namespace App\Model;

class DashboardData
{
    public function __construct(
        public readonly int $dueCards,
        public readonly int $newCards,
        public readonly int $newCardsToday,
        public readonly int $reviewCount,
        /**
         * @var list<array<string, mixed>> $decks
         */
        public readonly array $decks,
        /**
         * @var int[]
         */
        public readonly array $reviewData,
    ) {
    }
}
