<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Deck;
use App\Service\Factory\CardFactory;
use PHPUnit\Framework\TestCase;

class CardFactoryTest extends TestCase
{
    public function testSomething(): void
    {
        $card = CardFactory::create(
            'question',
            'answer',
            new Deck('deckname'),
        );
        $this->assertNotNull($card->getSm2State());
    }
}
