<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Model\CardFilter;
use App\Repository\CardRepository;
use App\Repository\DeckRepository;
use App\Tests\Factory\CardFactory;
use App\Tests\Factory\DeckFactory;
use App\Tests\Factory\ReviewLogFactory;
use App\Tests\Factory\SM2StateFactory;
use App\Tests\Factory\UserFactory;
use DateTime;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

class CardRepositoryTest extends KernelTestCase
{
    use ResetDatabase;
    use Factories;

    public function testGetCardsByDeckByLoggingInUserViaTokenStorage(): void
    {
        $user = UserFactory::createOne();

        // Boot kernel with test environment
        $kernel = self::bootKernel();
        $container = self::getContainer();

        $tokenStorage = $container->get('security.token_storage');

        // Create and set authentication token
        $token = new UsernamePasswordToken(
            $user->_real(),
            'main',
            $user->getRoles()
        );

        $tokenStorage->setToken($token);

        $card = CardFactory::createOne([
            'deck' => DeckFactory::createOne([
                'owner' => $user,
            ]),
        ]);

        /** @var CardRepository $cardRepository */
        $cardRepository = $container->get(CardRepository::class);

        $cards = $cardRepository->getCardsByDeck($card->getDeck())->getQuery()->getResult();

        $this->assertCount(expectedCount: 1, haystack: $cards);
    }

    public function testGetCardsByDeckByLoggingInUserViaMock(): void
    {
        $user = UserFactory::createOne();

        // Create your mock
        $securityMock = $this->createMock(Security::class);
        $securityMock->method('getUser')->willReturn($user->_real());

        // Boot kernel with test environment
        $kernel = self::bootKernel();

        // Get the container and replace the service before it's used
        $container = self::getContainer();

        // This is the correct way to override a service in Symfony tests
        self::getContainer()->set(Security::class, $securityMock);

        $card = CardFactory::createOne([
            'deck' => DeckFactory::createOne([
                'owner' => $user,
            ]),
        ]);

        /** @var CardRepository $cardRepository */
        $cardRepository = $container->get(CardRepository::class);

        $cards = $cardRepository->getCardsByDeck($card->getDeck())->getQuery()->getResult();

        $this->assertCount(expectedCount: 1, haystack: $cards);
    }

    public function testFindCardsForCardFilterForSM2(): void
    {
        $user = UserFactory::createOne();
        $otherUser = UserFactory::createOne();

        // Boot kernel with test environment
        $kernel = self::bootKernel();
        $container = self::getContainer();

        $tokenStorage = $container->get('security.token_storage');

        // Create and set authentication token
        $token = new UsernamePasswordToken(
            $user->_real(),
            'main',
            $user->getRoles()
        );

        $tokenStorage->setToken($token);

        $deck = DeckFactory::createOne([
            'owner' => $user,
        ]);

        // 3 cards which are due
        CardFactory::createMany(3, [
            'deck' => $deck,
            'sm2State' => SM2StateFactory::new([
                'nextReviewDate' => new DateTime('-1 Days'),
                'previousReviewDate' => new DateTime('-5 Days'),
            ]),
        ]);

        // introducing new card
        CardFactory::createOne([
            'deck' => $deck,
            'sm2State' => SM2StateFactory::new([
                'nextReviewDate' => new DateTime('-1 Days'),
                'previousReviewDate' => null,
            ]),
        ]);

        // checking that other users due cards don't appear
        CardFactory::createOne([
            'deck' => DeckFactory::createOne([
                'owner' => $otherUser,
            ]),
            'sm2State' => SM2StateFactory::new([
                'nextReviewDate' => new DateTime('-1 Days'),
                'previousReviewDate' => new DateTime('-5 Days'),
            ]),
        ]);

        /** @var CardRepository $cardRepository */
        $cardRepository = $container->get(CardRepository::class);

        /** @var DeckRepository $deckRepository */
        $deckRepository = $container->get(DeckRepository::class);

        $deck = $deckRepository->find($deck->getId());

        $cardFilter = new CardFilter($user->_real());
        $cardFilter->setDecks([$deck]);
        $cardFilter->setCardCount(5);

        $cards = $cardRepository->findCardsForCardFilterForSM2($cardFilter, 3);

        $this->assertCount(
            expectedCount: 4,
            haystack: $cards,
            message: '3 due cards + 1 new card but no due card of other user'
        );
    }

    public function testFindCardsIntroducedToday(): void
    {
        $user = UserFactory::createOne();
        $otherUser = UserFactory::createOne();

        // Boot kernel with test environment
        $kernel = self::bootKernel();
        $container = self::getContainer();

        $tokenStorage = $container->get('security.token_storage');

        // Create and set authentication token
        $token = new UsernamePasswordToken(
            $user->_real(),
            'main',
            $user->getRoles()
        );

        $tokenStorage->setToken($token);

        $deck = DeckFactory::createOne([
            'owner' => $user,
        ]);

        // Create the cards first
        $cards = CardFactory::createMany(5, [
            'deck' => $deck,
            'sm2State' => SM2StateFactory::new([
                'repetitions' => 0,
                'nextReviewDate' => new DateTime('+30 Minutes'),
                'previousReviewDate' => new DateTime('now'),
            ]),
        ]);

        // Then create ReviewLogs for each card
        foreach ($cards as $card) {
            ReviewLogFactory::createOne([
                'card' => $card,  // Reference the created card
                'algorithm' => 'sm2_mode',
                'rating' => 2,
                'reviewTime' => 0,
                'reviewedAt' => new DateTime('now'),
            ]);
        }

        // add cards that where seen yesterday
        $cardsSeenBefore = CardFactory::createMany(5, [
            'deck' => $deck,
            'sm2State' => SM2StateFactory::new([
                'repetitions' => 0,
                'nextReviewDate' => new DateTime('-30 Minutes'),
                'previousReviewDate' => new DateTime('today'),
            ]),
        ]);

        foreach ($cardsSeenBefore as $card) {
            ReviewLogFactory::createOne([
                'card' => $card,  // Reference the created card
                'algorithm' => 'sm2_mode',
                'rating' => 2,
                'reviewTime' => 0,
                'reviewedAt' => new DateTime('yesterday'),
            ]);
        }

        /** @var CardRepository $cardRepository */
        $cardRepository = $container->get(CardRepository::class);

        /** @var DeckRepository $deckRepository */
        $deckRepository = $container->get(DeckRepository::class);

        $deck = $deckRepository->find($deck->getId());

        $cardsIntroducedTodayCount = $cardRepository->getNewCardsIntroducedToday([$deck]);

        $this->assertEquals(5, $cardsIntroducedTodayCount, 'Cards with low ratings should still count toward daily limit');

        $cardFilter = new CardFilter($user->_real());
        $cardFilter->setDecks([$deck]);
        $cardFilter->setCardCount(15);

        $cards = $cardRepository->findCardsForCardFilterForSM2($cardFilter, 3);

        $this->assertCount(5, $cards);
    }
}
