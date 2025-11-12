<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\SM2State;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\ParameterType;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SM2State>
 */
class SM2StateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SM2State::class);
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws Exception
     */
    public function getStats(User $user): array
    {
        $sql = 'SELECT
    d.id AS id,
    d.name AS deckname,
    COUNT(CASE WHEN sm.next_review_date IS NULL THEN 1 END) AS new,
    COUNT(CASE WHEN sm.next_review_date IS NOT NULL AND sm.next_review_date <= NOW() THEN 1 END) AS due
FROM
    sm2_state sm
        JOIN card c ON c.id = sm.card_id
        JOIN deck d ON c.deck_id = d.id
        JOIN "user" u ON d.owner_id = u.id and u.id = :user
WHERE d.archived = false
GROUP BY
    d.id, d.name
ORDER BY due DESC;';

        $query = $this->getEntityManager()->getConnection()->prepare($sql);

        $query->bindValue('user', $user->getId(), ParameterType::INTEGER);
        $res = $query->executeQuery();

        return $res->fetchAllAssociative();
    }
}
