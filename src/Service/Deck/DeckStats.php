<?php

declare(strict_types=1);

namespace App\Service\Deck;

use App\Entity\Deck;
use App\Model\Deck\DeckStatistics;
use App\Repository\CardRepository;

class DeckStats
{
    public function __construct(
        private readonly CardRepository $cardRepository,
    ) {
    }

    public function getDeckStats(Deck $deck): DeckStatistics
    {
        return new DeckStatistics(
            $this->cardRepository->totalNewCards($deck),
            $this->cardRepository->cardsWithDueDate($deck)
        );
    }
}
