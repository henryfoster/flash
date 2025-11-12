<?php

declare(strict_types=1);

namespace App\Model;

class LearnSessionState
{
    /**
     * @param array<int> $cardIds
     */
    public function __construct(private array $cardIds, private int $initialCardCount)
    {
    }

    public function getNextCardId(): ?int
    {
        if (!$this->hasCardsLeft()) {
            return null;
        }

        return $this->cardIds[0];
    }

    public function insertCardId(int $cardId, int $position): void
    {
        array_splice($this->cardIds, $position, 0, [$cardId]);
    }

    public function removeFirstCard(): void
    {
        array_splice($this->cardIds, 0, 1);
    }

    /**
     * @return int[]
     */
    public function getCardIds(): array
    {
        return $this->cardIds;
    }

    public function getCardCount(): int
    {
        return count($this->cardIds);
    }

    public function getInitialCardCount(): int
    {
        return $this->initialCardCount;
    }

    public function hasCardsLeft(): bool
    {
        return $this->getCardCount() > 0;
    }
}
