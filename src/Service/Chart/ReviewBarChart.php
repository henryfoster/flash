<?php

declare(strict_types=1);

namespace App\Service\Chart;

use App\Model\ChartData;
use DateTime;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Chartjs\Model\Chart;

class ReviewBarChart
{
    public function __construct(
        private readonly ChartBuilderInterface $chartBuilder,
    ) {
    }

    /**
     * @param array<string, int|float> $reviewData
     */
    public function create(array $reviewData): Chart
    {
        $chartData = $this->prepareData($reviewData);

        // Create the chart
        $chart = $this->chartBuilder->createChart(Chart::TYPE_BAR);
        $chart->setData([
            'labels' => $chartData->labels,
            'datasets' => [
                [
                    'label' => 'Cards Reviewed',
                    'backgroundColor' => 'oklch(85.2% 0.199 91.936)',
                    'data' => $chartData->data,
                    'barPercentage' => 0.5, // Makes the bars thinner
                    'categoryPercentage' => 0.8,
                ],
            ],
        ]);

        $chart->setOptions([
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'title' => [
                        'display' => false,
                    ],
                    'ticks' => [
                        'font' => [
                            'size' => 14,
                        ],
                    ],
                    'border' => [
                        'dash' => [5, 5],
                    ],
                    'grid' => [
                        'color' => 'rgba(0, 0, 0, 0.1)',
                        'drawOnChartArea' => true,
                        'drawBorder' => false,
                    ],
                ],
                'x' => [
                    'title' => [
                        'display' => false,
                    ],
                    'ticks' => [
                        'font' => [
                            'size' => 14,
                        ],
                    ],
                    'border' => [
                        'dash' => [3, 3],
                    ],
                    'grid' => [
                        'color' => 'rgba(0, 0, 0, 0.05)',
                        'drawOnChartArea' => true,
                        'drawBorder' => false,
                    ],
                ],
            ],
            'plugins' => [
                'legend' => [
                    'labels' => [
                        'font' => [
                            'size' => 14,
                        ],
                    ],
                ],
                'title' => [
                    'display' => true,
                    'text' => 'Cards Reviewed Over the Last 14 Days',
                    'font' => [
                        'size' => 16,
                    ],
                ],
            ],
            'responsive' => true,
            'maintainAspectRatio' => false,
        ]);

        return $chart;
    }

    /**
     * @param array<string, int|float> $reviewData
     */
    private function prepareData(array $reviewData): ChartData
    {
        $labels = [];
        $data = [];
        for ($i = 0; $i < 14; ++$i) {
            $date = (new DateTime())->modify("-$i days");
            $dateString = $date->format('Y-m-d');
            $labels[] = $date->format('M d'); // Format: "Aug 09"
            $data[] = $reviewData[$dateString] ?? 0;
        }
        $labels = array_reverse($labels);
        $data = array_reverse($data);

        return new ChartData(labels: $labels, data: $data);
    }
}
