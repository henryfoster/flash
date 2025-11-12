<?php

declare(strict_types=1);

namespace App\Model\Mcp;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

class CardData
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 1, max: 500)]
    #[OA\Property(
        description: 'Question or concept (front of card) markdown',
        type: 'string'
    )]
    public string $front = '';

    #[Assert\NotBlank]
    #[Assert\Length(min: 1, max: 2000)]
    #[OA\Property(
        description: 'Answer or explanation (back of card) markdown',
        type: 'string'
    )]
    public string $back = '';
}
