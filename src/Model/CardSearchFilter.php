<?php

declare(strict_types=1);

namespace App\Model;

use App\Entity\User;

class CardSearchFilter
{
    private ?bool $starred = null;
    private ?bool $archived = null;
    private ?string $searchString = null;

    private User $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function getStarred(): ?bool
    {
        return $this->starred;
    }

    public function setStarred(?bool $starred): void
    {
        $this->starred = $starred;
    }

    public function getArchived(): ?bool
    {
        return $this->archived;
    }

    public function setArchived(?bool $archived): void
    {
        $this->archived = $archived;
    }

    public function getSearchString(): ?string
    {
        return $this->searchString;
    }

    public function setSearchString(?string $searchString): void
    {
        $this->searchString = $searchString;
    }

    public function getUser(): User
    {
        return $this->user;
    }
}
