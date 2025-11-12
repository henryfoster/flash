<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ReviewLog;
use DateTime;
use DateTimeInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\UnexpectedResultException;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @extends ServiceEntityRepository<ReviewLog>
 */
class ReviewLogRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly Security $security,
    ) {
        parent::__construct($registry, ReviewLog::class);
    }

    /**
     * @return array<string, int>
     */
    public function getReviewCountForDateRange(DateTimeInterface $startDate, DateTimeInterface $endDate): array
    {
        $qb = $this->createQueryBuilder('rl')
            ->select('CAST(rl.reviewedAt AS DATE) as reviewDate, COUNT(rl.id) as count')
            ->join('rl.card', 'card')
            ->join('card.deck', 'deck')
            ->andWhere('deck.owner = :owner')
            ->andWhere('rl.reviewedAt BETWEEN :startDate AND :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->setParameter('owner', $this->security->getUser())
            ->groupBy('reviewDate')
            ->orderBy('reviewDate', 'ASC')
            ->getQuery();

        $result = $qb->getResult();

        $data = [];
        foreach ($result as $row) {
            $data[$row['reviewDate']] = $row['count'];
        }

        return $data;
    }

    public function getReviewCountForToday(): int
    {
        $result = $this->createQueryBuilder('rl')
            ->select('count(rl.id) as reviewCount')
            ->join('rl.card', 'c')
            ->join('c.deck', 'd')
            ->andWhere('d.owner = :owner')
            ->setParameter('owner', $this->security->getUser())
            ->andWhere('rl.reviewedAt between :from and :until')
            ->setParameter('from', (new DateTime('today'))->setTime(0, 0))
            ->setParameter('until', (new DateTime('today'))->setTime(23, 59, 59))
            ->getQuery()->getSingleScalarResult();

        if (!is_int($result)) {
            throw new UnexpectedResultException('expected int');
        }

        return $result;
    }
}
