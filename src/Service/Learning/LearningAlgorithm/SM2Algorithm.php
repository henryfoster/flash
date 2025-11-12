<?php

declare(strict_types=1);

namespace App\Service\Learning\LearningAlgorithm;

use App\Entity\Card;
use App\Entity\ReviewLog;
use App\Entity\SM2State;
use App\Model\CardFilter;
use App\Model\DeckType;
use App\Model\Enum\SpacedRepetitionRating;
use App\Repository\CardRepository;
use App\Service\Learning\CardSession\CardSession;
use DateInterval;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use App\Exception\Learning\CardNotFoundException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class SM2Algorithm implements SpacedRepetitionAlgorithmInterface
{
    public const string MODE = 'sm2_mode';
    private const int FIRST_INTERVAL_RESET_IN_MIN = 30;
    private const int SECOND_INTERVAL_RESET_IN_MIN = 120; // 2h
    private const int THIRD_INTERVAL_RESET_IN_MIN = 1440; // 1day

    public function __construct(
        private readonly CardSession $cardSession,
        private readonly CardRepository $cardRepository,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(param: 'app.sm2.daily_new_card_limit')]
        private readonly int $dailyNewCards,
    ) {
    }

    public function initiateLearningCards(CardFilter $cardFilter): void
    {
        $cards = $this->cardRepository->findCardsForCardFilterForSM2($cardFilter, $this->dailyNewCards);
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
            throw CardNotFoundException::inSession();
        }

        $card = $this->cardRepository->find($cardId);

        if (!$card) {
            throw CardNotFoundException::withId($cardId);
        }

        $sm2State = $card->getSm2State() ?? new SM2State($card);

        $quality = SpacedRepetitionRating::from($rating)->getValue();
        $this->updateSM2State($sm2State, $quality);

        $card->setSm2State($sm2State);
        $reviewLog = new ReviewLog(
            card: $card,
            algorithm: self::MODE,
            rating: $rating,
            reviewedAt: new DateTime()
        );
        $card->addReviewLog($reviewLog);

        $this->entityManager->persist($reviewLog);
        $this->entityManager->persist($card);
        $this->entityManager->flush();

        $this->cardSession->removeCurrent();
    }

    private function updateSM2State(SM2State $state, int $quality): void
    {
        $repetitions = $state->getRepetitions();
        $easeFactor = $state->getEaseFactor();
        $intervalMinutes = $state->getIntervalInMinutes();
        $deck = $state->getCard()->getDeck();

        if ($quality >= 3) {
            $intervalMinutes = $this->getNewInterval(
                repetitions: $repetitions,
                easeFactor: $easeFactor,
                intervalMinutes: $intervalMinutes,
                isPracticeCard: DeckType::fromDeckName($deck->getName())->isPracticeType()
            );
            ++$repetitions;
        } else {
            $repetitions = 0;
            $intervalMinutes = self::FIRST_INTERVAL_RESET_IN_MIN; // Reset to x minutes if quality is low
        }

        $easeFactor = $easeFactor + (0.1 - (5 - $quality) * (0.08 + (5 - $quality) * 0.02));
        $easeFactor = max($easeFactor, 1.3);

        $nextReviewDate = new DateTime()->add(new DateInterval("PT{$intervalMinutes}M"));

        $state->update(
            repetitions: $repetitions,
            easeFactor: $easeFactor,
            intervalMinutes: $intervalMinutes,
            nextReviewDate: $nextReviewDate,
        );
    }

    private function getNewInterval(int $repetitions, float $easeFactor, int $intervalMinutes, bool $isPracticeCard): int
    {
        if ($isPracticeCard && $repetitions < 3) {
            $repetitions = $repetitions + 2;
        }

        if (0 === $repetitions) {
            return self::FIRST_INTERVAL_RESET_IN_MIN;
        } elseif (1 === $repetitions) {
            return self::SECOND_INTERVAL_RESET_IN_MIN;
        } elseif (2 === $repetitions) {
            return self::THIRD_INTERVAL_RESET_IN_MIN;
        } else {
            return (int) round($intervalMinutes * $easeFactor);
        }
    }

    #[Override]
    public function getKey(): string
    {
        return self::MODE;
    }
}
