<?php

declare(strict_types=1);

namespace App\Model;

class ChartData
{
    /**
     * @param array<string>    $labels
     * @param array<int|float> $data
     */
    public function __construct(
        public readonly array $labels,
        public readonly array $data,
    ) {
    }
}
