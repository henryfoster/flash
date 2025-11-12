<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Card;
use App\Entity\Deck;
use App\Model\CardFilter;
use App\Model\CardSearchFilter;
use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\UnexpectedResultException;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @extends ServiceEntityRepository<Card>
 */
class CardRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, private readonly Security $security)
    {
        parent::__construct($registry, Card::class);
    }

    public function getCardsByDeck(Deck $deck): QueryBuilder
    {
        $user = $this->security->getUser();

        return $this->createQueryBuilder('c')
            ->join('c.deck', 'd')
            ->join('c.sm2State', 'sm2')
            ->andWhere('d.owner = :owner')
            ->setParameter('owner', $user)
            ->andWhere('c.deck = :deck')
            ->setParameter('deck', $deck);
    }

    /**
     * @return Card[]
     */
    public function findCardsForCardFilterForPowerLearning(CardFilter $cardFilter): array
    {
        return $this->getFilteredQueryBuilder($cardFilter)->getQuery()->getResult();
    }

    public function getFilteredQueryBuilder(CardFilter $cardFilter): QueryBuilder
    {
        $qb = $this->createQueryBuilder('c')
            ->join('c.deck', 'd')
            ->join('c.sm2State', 'sm2')
            ->andWhere('d.owner = :owner')
            ->andWhere('c.archived = FALSE')
            ->setParameter('owner', $cardFilter->getUser())
            ->setMaxResults($cardFilter->getCardCount())
        ;

        if ($cardFilter->isStar()) {
            $qb->andWhere('c.star = TRUE');
        }
        if (!empty($cardFilter->getDecks())) {
            $qb->andWhere('c.deck IN (:decks)')
                ->setParameter('decks', $cardFilter->getDecks());
        }

        return $qb;
    }

    public function getQueryBuilderForCardSearch(CardSearchFilter $cardSearchFilter): QueryBuilder
    {
        $qb = $this->createQueryBuilder('c')
            ->leftJoin('c.deck', 'deck')
            ->join('c.sm2State', 'sm2')
            ->andWhere('deck.owner = :owner')
            ->setParameter('owner', $cardSearchFilter->getUser());

        if (false === empty($cardSearchFilter->getSearchString())) {
            $qb->andWhere(
                $qb->expr()->orX(
                    'ILIKE(c.frontContent, :filter) = true',
                    'ILIKE(c.backContent, :filter) = true',
                    'ILIKE(c.hint, :filter) = true',
                    'ILIKE(c.example, :filter) = true'
                )
            )
                ->setParameter('filter', '%'.$cardSearchFilter->getSearchString().'%');
        }
        if (null !== $cardSearchFilter->getArchived()) {
            $qb->andWhere('c.archived = :archived')
                ->setParameter('archived', $cardSearchFilter->getArchived());
        }
        if (null !== $cardSearchFilter->getStarred()) {
            $qb->andWhere('c.star = :star')
                ->setParameter('star', $cardSearchFilter->getStarred());
        }

        return $qb;
    }

    public function getDueCardsQueryBuilder(CardFilter $cardFilter): QueryBuilder
    {
        return $this->getFilteredQueryBuilder($cardFilter)
            ->andWhere('sm2.nextReviewDate <= :now')
            ->andWhere('sm2.previousReviewDate IS NOT NULL')  // Ensure it's not a new card
            ->setParameter('now', new DateTime());
    }

    /**
     * @param Deck[] $decks
     */
    public function getNewCardsIntroducedToday(array $decks): int
    {
        $qb = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->join('c.sm2State', 'sm2')
            ->join('c.deck', 'd')
            ->join('c.reviewLogs', 'rl')
            ->andWhere('d.owner = :owner')
            ->setParameter('owner', $this->security->getUser())
            ->andWhere('sm2.previousReviewDate >= :today')
            ->setParameter('today', new DateTime('today'))
            ->andWhere('rl.reviewedAt >= :today')
            ->andWhere('rl.id = (
              SELECT MIN(rl2.id)
              FROM App\Entity\ReviewLog rl2
              WHERE rl2.card = c
          )');  // Ensure this is the first review log for this card;

        if (!empty($decks)) {
            $qb = $qb->andWhere('c.deck IN (:decks)')
                ->setParameter('decks', $decks);
        }
        $result = $qb->getQuery()->getSingleScalarResult();
        if (!is_int($result)) {
            throw new UnexpectedResultException('expected int');
        }

        return $result;
    }

    /**
     * @return Card[]
     */
    public function findCardsForCardFilterForSM2(CardFilter $cardFilter, int $newCardLimit): array
    {
        // Fetch due cards
        $dueCards = $this->getDueCardsQueryBuilder($cardFilter)
            ->getQuery()
            ->getResult();

        // How many new cards fit into the user selected cardCount for this training session
        $newCardsToIntroduce = $cardFilter->getCardCount() - count($dueCards);

        if ($newCardsToIntroduce > 0) {
            // CTE handles daily limits per deck automatically
            $newCards = $this->getNewCardsWithWindowFunction($cardFilter, $newCardLimit);
            $allCards = array_merge($dueCards, $newCards);
        } else {
            $allCards = $dueCards;
        }

        shuffle($allCards);

        return array_slice($allCards, 0, $cardFilter->getCardCount());
    }

    /**
     * @return Card[]
     */
    public function getNewCardsWithWindowFunction(CardFilter $cardFilter, int $dailyLimitPerDeck = 3): array
    {
        // Get card IDs using window function with dynamic per-deck limits
        $sql = "
            WITH deck_limits AS (
                -- Calculate how many new cards each deck can still introduce today
                -- by subtracting already introduced cards from the daily limit
                SELECT
                    deck.id as deck_id,
                    GREATEST(0, :daily_limit - COALESCE(COUNT(introduced_today.card_id), 0)) as remaining_limit
                FROM deck
                LEFT JOIN (
                    -- Find cards that were introduced today (first time reviewed today)
                    -- A card is 'introduced today' if:
                    -- 1. It has been reviewed (sm2.previous_review_date IS NOT NULL)
                    -- 2. Its first review log entry is from today
                    SELECT c.deck_id, c.id as card_id
                    FROM card c
                    JOIN sm2_state sm2 ON sm2.card_id = c.id
                    JOIN review_log rl ON rl.card_id = c.id
                    WHERE sm2.previous_review_date IS NOT NULL
                    AND rl.reviewed_at >= :today
                    AND rl.id = (SELECT MIN(rl2.id) FROM review_log rl2 WHERE rl2.card_id = c.id)
                ) introduced_today ON introduced_today.deck_id = deck.id
                WHERE deck.owner_id = :owner
                AND deck.id IN (:deck_ids)
                GROUP BY deck.id
            )
            -- Main query: find available new cards and rank them per deck
            SELECT ranked_cards.id FROM (
                -- Rank available new cards within each deck
                SELECT card.id, card.deck_id,
                       ROW_NUMBER() OVER (PARTITION BY card.deck_id ORDER BY card.id) as row_num
                FROM card
                JOIN deck ON card.deck_id = deck.id
                JOIN sm2_state ON sm2_state.card_id = card.id
                LEFT JOIN review_log rl ON card.id = rl.card_id
                    AND rl.reviewed_at >= :today
                    AND rl.id = (SELECT MIN(rl2.id) FROM review_log rl2 WHERE rl2.card_id = card.id)
                WHERE deck.owner_id = :owner
                    AND card.archived = FALSE
                    AND deck.archived = FALSE
                    AND sm2_state.previous_review_date IS NULL  -- Never been reviewed (truly new)
                    AND rl.id IS NULL                          -- Not introduced today
                    AND deck.id IN (:deck_ids)
            ) ranked_cards
            JOIN deck_limits dl ON dl.deck_id = ranked_cards.deck_id
            WHERE ranked_cards.row_num <= dl.remaining_limit  -- Apply dynamic per-deck limit";

        $deckIds = array_map(fn ($deck) => $deck->getId(), $cardFilter->getDecks());

        $rsm = new ResultSetMapping();
        $rsm->addScalarResult('id', 'id');

        $query = $this->getEntityManager()->createNativeQuery($sql, $rsm);
        $query->setParameter('owner', $cardFilter->getUser()->getId());
        $query->setParameter('deck_ids', $deckIds, ArrayParameterType::INTEGER);
        $query->setParameter('today', (new DateTime('today'))->format('Y-m-d'));
        $query->setParameter('daily_limit', $dailyLimitPerDeck);
        $result = $query->getResult();
        $cardIds = array_column($result, 'id');

        if (empty($cardIds)) {
            return [];
        }

        return $this->createQueryBuilder('c')
            ->andWhere('c.id IN (:cardIds)')
            ->setParameter('cardIds', $cardIds)
            ->getQuery()
            ->getResult();
    }

    public function cardsWithDueDate(?Deck $deck = null): int
    {
        $qb = $this->createQueryBuilder('card')
            ->select('count(card.id) as count')
            ->leftJoin('card.sm2State', 'sm2State')
            ->andWhere('card.archived = FALSE')
            ->andWhere('sm2State.nextReviewDate < :now or sm2State.id IS NULL')
            ->setParameter('now', new DateTime())
            ->join('card.deck', 'deck')
            ->andWhere('deck.owner = :owner')
            ->setParameter('owner', $this->security->getUser());
        if ($deck) {
            $qb->andWhere('card.deck = :deck')
                ->setParameter('deck', $deck);
        }

        if (null === $deck) {
            $qb->andWhere('deck.archived = FALSE');
        }

        $result = $qb->getQuery()->getSingleScalarResult();
        if (!is_int($result)) {
            throw new UnexpectedResultException('expected int');
        }

        return $result;
    }

    public function totalNewCards(?Deck $deck = null): int
    {
        $qb = $this->createQueryBuilder('card')
            ->select('count(card.id) as count')
            ->leftJoin('card.sm2State', 'sm2State')
            ->andWhere('card.archived = FALSE')
            ->andWhere('sm2State.previousReviewDate IS NULL')
            ->join('card.deck', 'deck')
            ->andWhere('deck.owner = :owner')
            ->setParameter('owner', $this->security->getUser());

        if ($deck) {
            $qb->andWhere('card.deck = :deck')
                ->setParameter('deck', $deck);
        }

        if (null === $deck) {
            $qb->andWhere('deck.archived = FALSE');
        }

        $result = $qb->getQuery()->getSingleScalarResult();

        if (!is_int($result)) {
            throw new UnexpectedResultException('expected int');
        }

        return $result;
    }

    public function save(Card $card): Card
    {
        $this->getEntityManager()->persist($card);
        $this->getEntityManager()->flush();

        return $card;
    }

    public function remove(Card $card): void
    {
        $this->getEntityManager()->remove($card);
        $this->getEntityManager()->flush();
    }
}
