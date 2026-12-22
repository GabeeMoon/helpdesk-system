<?php

namespace App\Security\Voter;

use App\Entity\User;
use App\Enum\UserRole;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, User>
 */
class UserVoter extends Voter
{
    public const EDIT = 'USER_EDIT';
    public const ASSIGN_ROLE = 'USER_ASSIGN_ROLE';
    public const TOGGLE_ACTIVE = 'USER_TOGGLE_ACTIVE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::EDIT, self::ASSIGN_ROLE, self::TOGGLE_ACTIVE], true) && $subject instanceof User;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $actor = $token->getUser();
        if (!$actor instanceof User || !$actor->isActive()) {
            return false;
        }

        if (!$actor->getRole()->isPrivileged()) {
            return false;
        }

        /** @var User $target */
        $target = $subject;
        $isSelf = $actor->getId() !== null && $actor->getId() === $target->getId();

        if ($attribute === self::TOGGLE_ACTIVE) {
            if ($isSelf) {
                return false; // Nobody can deactivate themselves
            }
            if ($target->getRole() === UserRole::ROOT && $actor->getRole() !== UserRole::ROOT) {
                return false;
            }

            return true;
        }

        if ($attribute === self::ASSIGN_ROLE) {
            if ($isSelf) {
                return false; // Nobody can change/demote their own role
            }

            return $actor->getRole() === UserRole::ROOT || !$target->getRole()->isPrivileged();
        }

        // EDIT
        if ($actor->getRole() === UserRole::ROOT) {
            return true;
        }

        return $isSelf || !$target->getRole()->isPrivileged();
    }
}
