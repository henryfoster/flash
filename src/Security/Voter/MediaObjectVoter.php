<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\MediaObject;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, MediaObject|null>
 */
class MediaObjectVoter extends Voter
{
    public const EDIT = 'MEDIA_OBJECT_EDIT';
    public const VIEW = 'MEDIA_OBJECT_VIEW';

    protected function supports(string $attribute, mixed $subject): bool
    {
        // replace with your own logic
        // https://symfony.com/doc/current/security/voters.html

        return in_array($attribute, [self::EDIT, self::VIEW])
            && $subject instanceof MediaObject || null === $subject;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$subject instanceof MediaObject) {
            return false;
        }

        // if the user is anonymous, do not grant access
        if (!$user instanceof User) {
            return false;
        }

        // ... (check conditions and return true to grant permission) ...
        return match ($attribute) {
            self::VIEW, self::EDIT => $user->getId() === $subject->getOwner()->getId(),
            default => false,
        };
    }
}
