<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\DeckRepository;
use App\Tests\Factory\DeckFactory;
use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

class DeckRepositoryTest extends KernelTestCase
{
    use ResetDatabase;
    use Factories;

    public function testGetDecksToDo(): void
    {
        $user = UserFactory::createOne([
            'email' => 'user1@test.de',
        ]);

        $user2 = UserFactory::createOne();

        DeckFactory::createMany(2, [
            'owner' => $user,
        ]);

        /** @var DeckRepository $deckRepository */
        $deckRepository = static::getContainer()->get(DeckRepository::class);

        $usersDecks = $deckRepository->getDeckQueryBuilderForUser($user->_real())->getQuery()->getResult();

        $user2sDecks = $deckRepository->getDeckQueryBuilderForUser($user2->_real())->getQuery()->getResult();

        $this->assertCount(expectedCount: 2, haystack: $usersDecks);
        $this->assertCount(expectedCount: 0, haystack: $user2sDecks);
    }
}
