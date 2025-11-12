<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Repository\CardRepository;
use App\Repository\UserRepository;
use App\Tests\Factory\ReviewLogFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use DateTime;

class AppFixtures extends Fixture
{
    public function __construct(
        private CardRepository $cardRepository,
        private UserRepository $userRepository,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $owner = $this->userRepository->find(4);
        $cards = $this->cardRepository->createQueryBuilder('c')
            ->join('c.deck', 'd')
            ->andWhere('d.owner = :owner')
        ->setParameter('owner', $owner)->getQuery()->getResult();

        foreach ($cards as $key => $card) {
            if (0 === $key % 2) {
                continue;
            }

            ReviewLogFactory::createOne([
                'card' => $card,
                'reviewedAt' => new DateTime('-14 days'),
            ]);
        }
    }
}
