<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Deck;
use App\Entity\User;
use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Deck>
 */
class DeckRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Deck::class);
    }

    public function getDeckQueryBuilderForUser(User $user): QueryBuilder
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.owner = :user')
            ->setParameter('user', $user)
            ->orderBy('d.archived', 'ASC')
            ->addOrderBy('d.createdAt', 'DESC');
    }

    public function findByUserAndDeckName(User $user, string $deckName): ?Deck
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.owner = :user')
            ->andWhere('LOWER(d.name) = LOWER(:deckName)')
            ->setParameter('deckName', $deckName)
            ->setParameter('user', $user)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function createBaseQueryWithCards(?QueryBuilder $queryBuilder = null): QueryBuilder
    {
        if (!$queryBuilder) {
            $queryBuilder = $this->createQueryBuilder('deck');
        }

        return $queryBuilder
            ->leftJoin('deck.cards', 'card')
            ->leftJoin('card.sm2State', 'sm2State');
    }

    public function addArchivedFilter(bool $archived, QueryBuilder $queryBuilder): QueryBuilder
    {
        return $queryBuilder->andWhere('deck.archived = :isArchived')
            ->andWhere('card.archived = :isArchived')
            ->setParameter('isArchived', $archived);
    }

    public function addOwnerFilter(User $owner, QueryBuilder $queryBuilder): QueryBuilder
    {
        return $queryBuilder->andWhere('deck.owner = :deckOwner')
            ->setParameter('deckOwner', $owner);
    }

    private function buildDueCardsCondition(QueryBuilder $queryBuilder): \Doctrine\ORM\Query\Expr\Andx
    {
        $queryBuilder->setParameter('now', new DateTime());

        return $queryBuilder->expr()->andX(
            $queryBuilder->expr()->isNotNull('sm2State.previousReviewDate'),
            $queryBuilder->expr()->lte('sm2State.nextReviewDate', ':now')
        );
    }

    private function buildNewCardsWithDailyLimitCondition(QueryBuilder $queryBuilder, int $dailyLimit): \Doctrine\ORM\Query\Expr\Andx
    {
        $availableNewCardsSubquery = $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(availableNewCards)')
            ->from('App\Entity\Card', 'availableNewCards')
            ->join('availableNewCards.sm2State', 'availableNewSm2')
            ->andWhere('availableNewCards.archived = FALSE')
            ->andWhere('availableNewSm2.previousReviewDate IS NULL')
            ->andWhere('availableNewCards.deck = deck');

        $countNewCardsDoneToday = $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(todayCards)')
            ->from('App\Entity\Card', 'todayCards')
            ->join('todayCards.sm2State', 'todaySm2')
            ->join('todayCards.reviewLogs', 'todayReviewLogs')
            ->andWhere('todayCards.deck = deck')
            ->andWhere('todayCards.archived = FALSE')
            ->andWhere('todayReviewLogs.reviewedAt >= :today')
            ->andWhere('todayReviewLogs.id = (
                SELECT min(rl2.id)
                FROM App\Entity\ReviewLog rl2
                WHERE rl2.card = todayCards
            )')
            ->setParameter('today', new DateTime()->setTime(0, 0, 0));

        $queryBuilder->setParameter('dailyLimit', $dailyLimit);

        return $queryBuilder->expr()->andX(
            "({$availableNewCardsSubquery->getDQL()}) > 0",
            "({$countNewCardsDoneToday->getDQL()}) < :dailyLimit"
        );
    }

    public function addSm2AvailableCardsFilter(QueryBuilder $queryBuilder, int $dailyLimit = 3): QueryBuilder
    {
        return $queryBuilder->andWhere(
            $queryBuilder->expr()->orX(
                $this->buildDueCardsCondition($queryBuilder),
                $this->buildNewCardsWithDailyLimitCondition($queryBuilder, $dailyLimit)
            )
        );
    }

    public function save(Deck $deck): Deck
    {
        $this->getEntityManager()->persist($deck);
        $this->getEntityManager()->flush();

        return $deck;
    }

    public function remove(Deck $deck): void
    {
        $this->getEntityManager()->remove($deck);
        $this->getEntityManager()->flush();
    }
}
