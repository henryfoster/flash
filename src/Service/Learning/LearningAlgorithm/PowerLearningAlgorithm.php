<?php

declare(strict_types=1);

namespace App\Service\Learning\LearningAlgorithm;

use App\Entity\Card;
use App\Model\CardFilter;
use App\Model\Enum\SpacedRepetitionRating;
use App\Repository\CardRepository;
use App\Service\Learning\CardSession\CardSession;
use App\Service\Learning\CardSession\SessionStatistics;
use App\Exception\Learning\LearningSessionException;

class PowerLearningAlgorithm implements SpacedRepetitionAlgorithmInterface
{
    public const string MODE = 'power_learning_mode';

    public function __construct(
        private readonly CardSession $cardSession,
        private readonly SessionStatistics $sessionStatistics,
        private readonly CardRepository $cardRepository,
    ) {
    }

    public function initiateLearningCards(CardFilter $cardFilter): void
    {
        $cards = $this->cardRepository->findCardsForCardFilterForPowerLearning($cardFilter);
        $this->cardSession->startSession($cards);
    }

    public function getNextCard(): ?Card
    {
        $cardId = $this->cardSession->getNextCardId();
        if (null === $cardId) {
            return null;
        }

        return $this->cardRepository->find($cardId);
    }

    public function rateCard(int $rating): void
    {
        $cardId = $this->cardSession->getNextCardId();
        if (null === $cardId) {
            throw LearningSessionException::sessionNotFound();
        }
        $totalCards = $this->sessionStatistics->getRemainingCardCount();
        $insertPosition = SpacedRepetitionRating::from($rating)->getInsertPositionForPowerLearning($totalCards);
        $this->cardSession->removeCurrent();
        if ($this->cardNeedsRepetition($insertPosition)) {
            $this->cardSession->insertCard($cardId, $insertPosition);
        }
    }

    private function cardNeedsRepetition(int $insertPosition): bool
    {
        return 0 <= $insertPosition;
    }

    public function getKey(): string
    {
        return self::MODE;
    }
}
