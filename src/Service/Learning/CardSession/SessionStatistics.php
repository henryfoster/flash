<?php

declare(strict_types=1);

namespace App\Service\Learning\CardSession;

use App\Service\Learning\SessionRepository\SessionRepositoryInterface;

class SessionStatistics
{
    public function __construct(private readonly SessionRepositoryInterface $sessionRepository)
    {
    }

    public function getRemainingCardCount(): int
    {
        $session = $this->sessionRepository->load();

        return $session ? $session->getCardCount() : 0;
    }

    public function getTotalCardCount(): int
    {
        $session = $this->sessionRepository->load();

        return $session ? $session->getInitialCardCount() : 0;
    }
}
