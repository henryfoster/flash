<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\UserSubscription;
use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserSubscription>
 */
class UserSubscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserSubscription::class);
    }

    /**
     * @return UserSubscription[]
     */
    public function getSubscriptionsForNotifications(): array
    {
        $qb = $this->createQueryBuilder('us');

        $subquery = $this->createQueryBuilder('us2')
            ->select('MAX(rl.reviewedAt)')
            ->join('us.user', 'u')
            ->join('u.decks', 'd')
            ->join('d.cards', 'c')
            ->join('c.reviewLogs', 'rl')
            ->andWhere('d.archived = false')
            ->andWhere('c.archived = false')
            ->andWhere('us.user = us2.user')
            ->getDQL();

        return $qb->andWhere($qb->expr()->gt(':oneHour', '('.$subquery.')'))
            ->setParameter('oneHour', new DateTime('-2 hours'))
            ->getQuery()->getResult();
    }

    //    /**
    //     * @return UserSubscription[] Returns an array of UserSubscription objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('u.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?UserSubscription
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
