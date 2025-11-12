<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Service\Chart\ReviewBarChart;
use App\Service\Dashboard\DashboardStatistics;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_dashboard')]
    public function index(
        DashboardStatistics $dashboardStatistics,
        ReviewBarChart $reviewBarChart,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $dashboardData = $dashboardStatistics->createDashboardStatistics($user);
        $chart = $reviewBarChart->create($dashboardData->reviewData);

        return $this->render('dashboard.html.twig', [
            'dashboardData' => $dashboardData,
            'chart' => $chart,
        ]);
    }
}
