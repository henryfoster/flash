<?php

declare(strict_types=1);

namespace App\Model\Mcp;

use Symfony\Component\Validator\Constraints as Assert;
use OpenApi\Attributes as OA;

class CreateFlashCardInput
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 1, max: 50)]
    #[OA\Property(
        description: 'Name of the deck (e.g. "PHP", "JS")',
        type: 'string'
    )]
    public string $deck = '';

    /**
     * @var CardData[] $cards
     */
    #[Assert\NotBlank]
    #[Assert\Count(min: 1, max: 20)]
    #[Assert\Valid]
    #[OA\Property(
        description: 'Array of flashcards to create',
        type: 'array',
        items: new OA\Items(ref: '#/components/schemas/CardData')
    )]
    public array $cards = [];
}
