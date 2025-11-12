<?php

declare(strict_types=1);

namespace App\Service\Learning\LearningAlgorithm;

use App\Entity\Card;
use App\Model\CardFilter;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.spaced_repetition_algorithm')]
interface SpacedRepetitionAlgorithmInterface
{
    public function getKey(): string;

    /**
     *  The way of retrieving cards depends on the algorithm
     *  for example spaced repetition will only retrieve cards
     *  which are due.
     */
    public function initiateLearningCards(CardFilter $cardFilter): void;

    public function getNextCard(): ?Card;

    public function rateCard(int $rating): void;
}
