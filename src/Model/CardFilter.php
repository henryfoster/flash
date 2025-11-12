<?php

declare(strict_types=1);

namespace App\Model;

use App\Entity\Deck;
use App\Entity\User;

class CardFilter
{
    private bool $star = false;

    /** @var array<Deck> */
    private array $decks = [];
    private int $cardCount = 15;

    private User $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function isStar(): bool
    {
        return $this->star;
    }

    public function setStar(bool $star): void
    {
        $this->star = $star;
    }

    /**
     * @return Deck[]
     */
    public function getDecks(): array
    {
        return $this->decks;
    }

    /**
     * @param Deck[] $decks
     */
    public function setDecks(array $decks): void
    {
        $this->decks = $decks;
    }

    public function getCardCount(): int
    {
        return $this->cardCount;
    }

    public function setCardCount(int $cardCount): void
    {
        $this->cardCount = $cardCount;
    }

    public function getUser(): User
    {
        return $this->user;
    }
}
