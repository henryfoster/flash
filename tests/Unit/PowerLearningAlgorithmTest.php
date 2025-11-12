<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Card;
use App\Entity\User;
use App\Model\CardFilter;
use App\Model\Enum\SpacedRepetitionRating;
use App\Repository\CardRepository;
use App\Service\Learning\CardSession\CardSession;
use App\Service\Learning\CardSession\SessionStatistics;
use App\Service\Learning\LearningAlgorithm\PowerLearningAlgorithm;
use App\Exception\Learning\LearningSessionException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class PowerLearningAlgorithmTest extends TestCase
{
    private MockObject|CardRepository $cardRepository;
    private PowerLearningAlgorithm $powerLearningAlgorithm;

    private MockObject|CardSession $cardSession;
    private MockObject|SessionStatistics $sessionStatistics;

    public function setUp(): void
    {
        $this->cardSession = $this->createMock(CardSession::class);
        $this->sessionStatistics = $this->createMock(SessionStatistics::class);

        $this->cardRepository = $this->createMock(CardRepository::class);

        $this->powerLearningAlgorithm = new PowerLearningAlgorithm(
            $this->cardSession,
            $this->sessionStatistics,
            $this->cardRepository,
        );
    }

    public function testInitiateLearningCards(): void
    {
        $cardFilter = new CardFilter(new User('email@test.de'));

        $card1 = $this->createMock(Card::class);
        $card1->method('getId')->willReturn(1);

        $card2 = $this->createMock(Card::class);
        $card2->method('getId')->willReturn(2);

        $cards = [$card1, $card2];

        $this->cardRepository->expects($this->once())
            ->method('findCardsForCardFilterForPowerLearning')
            ->with($cardFilter)
            ->willReturn($cards);

        $this->cardSession->expects($this->once())
            ->method('startSession')
            ->with([$card1, $card2])
        ;

        $this->powerLearningAlgorithm->initiateLearningCards($cardFilter);
    }

    public function testGetNextCard(): void
    {
        $card = $this->createMock(Card::class);
        $card->method('getId')->willReturn(1);

        $this->cardSession->expects($this->once())
            ->method('getNextCardId')
            ->willReturn(1);

        $this->cardRepository->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($card);

        $nextCard = $this->powerLearningAlgorithm->getNextCard();

        $this->assertSame(expected: $card, actual: $nextCard);
    }

    public function testRateCardMarkedAsEasy(): void
    {
        $this->cardSession->expects($this->once())
            ->method('getNextCardId')
            ->willReturn(1);
        $this->sessionStatistics->expects($this->once())
            ->method('getRemainingCardCount')
            ->willReturn(4);
        $this->cardSession->expects($this->once())
            ->method('removeCurrent');
        $this->cardSession->expects($this->never())
            ->method('insertCard');

        $this->powerLearningAlgorithm->rateCard(SpacedRepetitionRating::EASY->value);
    }

    public function testRateCardMarkedAsHard(): void
    {
        $this->cardSession->expects($this->once())
            ->method('getNextCardId')
            ->willReturn(1);
        $this->sessionStatistics->expects($this->once())
            ->method('getRemainingCardCount')
            ->willReturn(4);
        $this->cardSession->expects($this->once())
            ->method('removeCurrent');
        $this->cardSession->expects($this->once())
            ->method('insertCard')
            ->with(1, 2);

        $this->powerLearningAlgorithm->rateCard(SpacedRepetitionRating::HARD->value);
    }

    public function testRateCardThrowsLearningSessionExceptionWhenCardIdIsNull(): void
    {
        $this->cardSession->method('getNextCardId')->willReturn(null);

        $this->expectException(LearningSessionException::class);
        $this->expectExceptionMessage('Learning session is not defined. Please start a new session.');

        $this->powerLearningAlgorithm->rateCard(SpacedRepetitionRating::GOOD->value);
    }
}
