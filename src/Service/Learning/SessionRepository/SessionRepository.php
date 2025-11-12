<?php

declare(strict_types=1);

namespace App\Service\Learning\SessionRepository;

use App\Model\LearnSessionState;
use App\Service\Learning\SessionStorage\StorageInterface;

class SessionRepository implements SessionRepositoryInterface
{
    public function __construct(private readonly StorageInterface $storage)
    {
    }

    public function load(): ?LearnSessionState
    {
        $sessionData = $this->storage->retrieve(SessionRepositoryInterface::LEARN_SESSION, null);
        if (null === $sessionData) {
            return null;
        }

        return new LearnSessionState($sessionData[SessionRepositoryInterface::CARD_IDS], $sessionData[SessionRepositoryInterface::INITIAL_CARD_COUNT]);
    }

    public function save(LearnSessionState $learnSessionState): void
    {
        $this->storage->store(SessionRepositoryInterface::LEARN_SESSION, [
            SessionRepositoryInterface::CARD_IDS => $learnSessionState->getCardIds(),
            SessionRepositoryInterface::INITIAL_CARD_COUNT => $learnSessionState->getInitialCardCount(),
        ]);
    }

    public function clear(): void
    {
        $this->storage->delete(SessionRepositoryInterface::LEARN_SESSION);
    }
}
