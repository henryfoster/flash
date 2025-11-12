<?php

declare(strict_types=1);

namespace App\Service\Learning\SessionRepository;

use App\Model\LearnSessionState;

interface SessionRepositoryInterface
{
    public const string LEARN_SESSION = 'learn_session';
    public const string CARD_IDS = 'card_ids';
    public const string INITIAL_CARD_COUNT = 'initial_card_count';

    public function load(): ?LearnSessionState;

    public function save(LearnSessionState $learnSessionState): void;

    public function clear(): void;
}
