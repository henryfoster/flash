<?php

declare(strict_types=1);

namespace App\Service\Learning\CardSession;

use App\Entity\Card;
use App\Model\LearnSessionState;
use App\Service\Learning\SessionRepository\SessionRepositoryInterface;
use App\Exception\Learning\LearningSessionException;

class CardSession
{
    public function __construct(
        private readonly SessionRepositoryInterface $sessionRepository,
    ) {
    }

    /**
     * @param Card[] $cards
     */
    public function startSession(array $cards): void
    {
        $cardIds = [];
        foreach ($cards as $card) {
            $id = $card->getId();
            if (null !== $id) {
                $cardIds[] = $id;
            }
        }

        $this->sessionRepository->save(
            new LearnSessionState(
                cardIds: $cardIds,
                initialCardCount: count($cards),
            ),
        );
    }

    public function getNextCardId(): ?int
    {
        $session = $this->sessionRepository->load();

        return $session?->getNextCardId();
    }

    public function removeCurrent(): void
    {
        $session = $this->sessionRepository->load();
        if (!$session) {
            throw LearningSessionException::sessionNotFound();
        }
        $session->removeFirstCard();
        $this->sessionRepository->save($session);
    }

    public function insertCard(int $cardId, int $position): void
    {
        $session = $this->sessionRepository->load();
        if (!$session) {
            throw LearningSessionException::sessionNotFound();
        }
        $session->insertCardId($cardId, $position);
        $this->sessionRepository->save($session);
    }
}
