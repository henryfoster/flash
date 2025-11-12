<?php

declare(strict_types=1);

namespace App\Service\Dashboard;

use App\Entity\User;
use App\Model\DashboardData;
use App\Repository\CardRepository;
use App\Repository\ReviewLogRepository;
use App\Repository\SM2StateRepository;
use DateTime;

class DashboardStatistics
{
    public function __construct(
        private CardRepository $cardRepository,
        private SM2StateRepository $stateRepository,
        private ReviewLogRepository $reviewLogRepository,
    ) {
    }

    public function createDashboardStatistics(User $user): DashboardData
    {
        $dueCards = $this->cardRepository->cardsWithDueDate();
        $newCards = $this->cardRepository->totalNewCards();
        $newCardsToday = $this->cardRepository->getNewCardsIntroducedToday([]);
        $reviewCount = $this->reviewLogRepository->getReviewCountForToday();
        $decks = $this->stateRepository->getStats($user);
        $today = new DateTime();
        $startDate = (new DateTime())->modify('-13 days'); // 14 days including today
        $reviewData = $this->reviewLogRepository->getReviewCountForDateRange(startDate: $startDate, endDate: $today);

        return new DashboardData(
            dueCards: $dueCards,
            newCards: $newCards,
            newCardsToday: $newCardsToday,
            reviewCount: $reviewCount,
            decks: $decks,
            reviewData: $reviewData,
        );
    }
}
