<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Card;
use App\Entity\Deck;
use App\Entity\SM2State;
use App\Entity\User;
use App\Model\CardFilter;
use App\Model\Enum\SpacedRepetitionRating;
use App\Repository\CardRepository;
use App\Service\Learning\CardSession\CardSession;
use App\Service\Learning\LearningAlgorithm\SM2Algorithm;
use App\Exception\Learning\CardNotFoundException;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SM2AlgorithmTest extends TestCase
{
    private MockObject|CardSession $cardSession;
    private MockObject|CardRepository $cardRepository;
    private MockObject|EntityManagerInterface $entityManager;
    private SM2Algorithm $sm2Algorithm;

    public function setUp(): void
    {
        $this->cardSession = $this->createMock(CardSession::class);
        $this->cardRepository = $this->createMock(CardRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);

        $this->sm2Algorithm = new SM2Algorithm(
            cardSession: $this->cardSession,
            cardRepository: $this->cardRepository,
            entityManager: $this->entityManager,
            dailyNewCards: 3,
        );
    }

    public function testInitiateLearningCards(): void
    {
        $cardFilter = new CardFilter(new User('test@email.de'));

        $card1 = $this->createMock(Card::class);
        $card1->method('getId')->willReturn(1);

        $card2 = $this->createMock(Card::class);
        $card2->method('getId')->willReturn(2);

        $cards = [$card1, $card2];

        $this->cardRepository->expects($this->once())
            ->method('findCardsForCardFilterForSM2')
            ->with($cardFilter)
            ->willReturn($cards);

        $this->cardSession->expects($this->once())
            ->method('startSession')
            ->with([$card1, $card2])
        ;

        $this->sm2Algorithm->initiateLearningCards($cardFilter);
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

        $nextCard = $this->sm2Algorithm->getNextCard();

        $this->assertSame(expected: $card, actual: $nextCard);
    }

    public function testRateCardMarkedAsEasy(): void
    {
        $this->cardSession->expects($this->once())
            ->method('getNextCardId')
            ->willReturn(1);


        $card = new Card(
            'question',
            'answer',
            new Deck('name')
        );
        $sm2State = new SM2State($card);

        $this->cardRepository->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($card);

        $this->entityManager->expects($this->exactly(2))
            ->method('persist');

        $this->entityManager->expects($this->once())
            ->method('flush');


        $this->cardSession->expects($this->once())
            ->method('removeCurrent');

        $this->sm2Algorithm->rateCard(SpacedRepetitionRating::EASY->value);

        $this->assertNotNull($card->getSm2State());
        $this->assertNotEmpty($card->getReviewLogs());
        $this->assertGreaterThan(
            new DateTime(),
            $card->getSm2State()->getNextReviewDate()
        );
        $this->assertLessThanOrEqual(
            new DateTime(),
            $card->getSm2State()->getPreviousReviewDate()
        );
        $this->assertEquals(1, $card->getSm2State()->getRepetitions());
        $this->assertEquals(30, $card->getSm2State()->getIntervalInMinutes());

        $reviewLog = $card->getReviewLogs()->first();
        $this->assertEquals(5, $reviewLog->getRating());
        $this->assertLessThanOrEqual(new DateTime(), $reviewLog->getReviewedAt());

    }

    /**
     * @dataProvider ratingProvider
     */
    public function testRateCardMarkedAsNotAgain10Times(SpacedRepetitionRating $rating): void
    {
        $card = new Card(
            'question',
            'answer',
            new Deck('name')
        );
        $sm2State = new SM2State($card);
        $card->setSm2State($sm2State);

        $this->cardSession->expects($this->exactly(10))
            ->method('getNextCardId')
            ->willReturn(1);

        $this->cardRepository->expects($this->exactly(10))
            ->method('find')
            ->with(1)
            ->willReturn($card);

        $this->entityManager->expects($this->exactly(20))
            ->method('persist');

        $this->entityManager->expects($this->exactly(10))
            ->method('flush');

        $this->cardSession->expects($this->exactly(10))
            ->method('removeCurrent');

        $expectedIntervals = [];

        for ($i = 1; $i <= 10; $i++) {
            $this->sm2Algorithm->rateCard($rating->value);
            $expectedIntervals[$i] = $card->getSm2State()->getIntervalInMinutes();
        }

        $this->assertEquals(30, $expectedIntervals[1]);    // First: 30 minutes
        $this->assertEquals(120, $expectedIntervals[2]);   // Second: 2 hours
        $this->assertEquals(1440, $expectedIntervals[3]);  // Third: 1 day

        // For repetitions > 2, interval = previous * easeFactor
        // easeFactor starts at 2.5 and increases with quality=5
        $this->assertGreaterThan(1440, $expectedIntervals[4]);
        $this->assertGreaterThan($expectedIntervals[4], $expectedIntervals[5]);
        $this->assertGreaterThan($expectedIntervals[5], $expectedIntervals[6]);

        // Print intervals for manual verification
        echo "\nInterval progression for 10 consecutive {$rating->name} ratings:\n";
        for ($i = 1; $i <= 10; $i++) {
            echo "Rating $i: {$expectedIntervals[$i]} minutes\n";
        }
    }

    /**
     * @return array<SpacedRepetitionRating[]>
     */
    private static function RatingProvider(): array
    {
        return [
            'marked as easy' => [SpacedRepetitionRating::EASY],
            'marked as good' => [SpacedRepetitionRating::GOOD],
            'marked as hard' => [SpacedRepetitionRating::HARD],
        ];
    }



    public function testRateCardMarkedAsAgain(): void
    {
        $this->cardSession->expects($this->once())
            ->method('getNextCardId')
            ->willReturn(1);


        $card = new Card(
            'question',
            'answer',
            new Deck('name')
        );
        $sm2State = new SM2State($card);

        $this->cardRepository->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($card);

        $this->entityManager->expects($this->exactly(2))
            ->method('persist');

        $this->entityManager->expects($this->once())
            ->method('flush');


        $this->cardSession->expects($this->once())
            ->method('removeCurrent');

        $this->sm2Algorithm->rateCard(SpacedRepetitionRating::AGAIN->value);

        $this->assertNotNull($card->getSm2State());
        $this->assertNotEmpty($card->getReviewLogs());
        $this->assertGreaterThan(
            new DateTime(),
            $card->getSm2State()->getNextReviewDate()
        );
        $this->assertLessThanOrEqual(
            new DateTime(),
            $card->getSm2State()->getPreviousReviewDate()
        );
        $this->assertEquals(0, $card->getSm2State()->getRepetitions());
        $this->assertEquals(30, $card->getSm2State()->getIntervalInMinutes());

        $reviewLog = $card->getReviewLogs()->first();
        $this->assertEquals(0, $reviewLog->getRating());
        $this->assertLessThanOrEqual(new DateTime(), $reviewLog->getReviewedAt());
    }

    public function testRateCardThrowsCardNotFoundExceptionWhenCardNotFound(): void
    {
        $this->cardSession->method('getNextCardId')->willReturn(999);
        $this->cardRepository->method('find')->with(999)->willReturn(null);

        $this->expectException(CardNotFoundException::class);
        $this->expectExceptionMessage('Card with ID 999 not found in learning session');

        $this->sm2Algorithm->rateCard(SpacedRepetitionRating::GOOD->value);
    }
}
