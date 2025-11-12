<?php
declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Deck;
use App\Model\DeckType;
use PHPUnit\Framework\TestCase;

class DeckTest extends TestCase
{
    public function testIsPracticeDeck(): void
    {
        $deck = new Deck('test');
        $this->assertFalse(DeckType::fromDeckName($deck->getName())->isPracticeType());

        $practiceDeck = new Deck('deck [coding]');
        $this->assertTrue(DeckType::fromDeckName($practiceDeck->getName())->isPracticeType());
    }
}
