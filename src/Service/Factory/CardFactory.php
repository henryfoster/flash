<?php

declare(strict_types=1);

namespace App\Service\Factory;

use App\Entity\Card;
use App\Entity\Deck;
use App\Entity\SM2State;

class CardFactory
{
    public static function create(
        string $frontContent,
        string $backContent,
        Deck $deck,
    ): Card {
        $card = new Card($frontContent, $backContent, $deck);
        $sm2State = new SM2State($card);
        $card->setSm2State($sm2State);

        return $card;
    }
}
