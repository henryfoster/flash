<?php

declare(strict_types=1);

namespace App\Model\Dto;

use App\Model\Enum\SpacedRepetitionRating;
use Symfony\Component\Validator\Constraints as Assert;

class CardRatingDto
{
    public function __construct(
        #[Assert\GreaterThanOrEqual(SpacedRepetitionRating::AGAIN->value)]
        #[Assert\LessThanOrEqual(SpacedRepetitionRating::EASY->value)]
        #[Assert\Regex(pattern: '/[0345]/')]
        public readonly int $rating,
    ) {
    }
}
