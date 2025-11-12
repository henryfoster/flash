<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\Deck;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Deck|null>
 */
class DeckVoter extends Voter
{
    public const string EDIT = 'DECK_EDIT';
    public const string VIEW = 'DECK_VIEW';

    protected function supports(string $attribute, mixed $subject): bool
    {
        // replace with your own logic
        // https://symfony.com/doc/current/security/voters.html

        return in_array($attribute, [self::EDIT, self::VIEW])
            && $subject instanceof Deck || null === $subject;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (null === $subject) {
            return true;
        }

        // if the user is anonymous, do not grant access
        if (!$user instanceof User) {
            return false;
        }

        $owner = $subject->getOwner();
        if (null === $owner) {
            return false;
        }


        // ... (check conditions and return true to grant permission) ...
        return match ($attribute) {
            self::VIEW, self::EDIT => $user->getId() === $owner->getId(),
            default => false,
        };
    }
}
