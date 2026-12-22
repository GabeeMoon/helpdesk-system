<?php

namespace App\Security\Voter;

use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\UserRole;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Ticket>
 */
class TicketVoter extends Voter
{
    public const VIEW = 'TICKET_VIEW';
    public const REPLY = 'TICKET_REPLY';
    public const INTERNAL_NOTE = 'TICKET_INTERNAL_NOTE';
    public const EDIT = 'TICKET_EDIT';
    public const CHANGE_STATUS = 'TICKET_CHANGE_STATUS';
    public const ASSIGN = 'TICKET_ASSIGN';
    public const DELETE = 'TICKET_DELETE';

    private const ATTRIBUTES = [
        self::VIEW,
        self::REPLY,
        self::INTERNAL_NOTE,
        self::EDIT,
        self::CHANGE_STATUS,
        self::ASSIGN,
        self::DELETE,
    ];

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, self::ATTRIBUTES, true) && $subject instanceof Ticket;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User || !$user->isActive()) {
            return false;
        }

        /** @var Ticket $ticket */
        $ticket = $subject;
        $role = $user->getRole();

        if ($role === UserRole::ROOT) {
            return true;
        }

        if ($attribute === self::DELETE) {
            return false; // Only ROOT can delete tickets
        }

        if ($role === UserRole::ADMIN) {
            return true;
        }

        $isCreator = $ticket->getCreator()->getId() !== null && $ticket->getCreator()->getId() === $user->getId();
        $isAssignee = $ticket->getAssignee() !== null && $ticket->getAssignee()->getId() === $user->getId();
        $isCoparticipant = $this->isCoparticipant($ticket, $user);
        $sameDepartment = $user->getDepartment() !== null
            && $ticket->getCategory()?->getDepartment()?->getId() === $user->getDepartment()->getId();

        if ($role === UserRole::AGENT) {
            $canSee = $isCreator || $isAssignee || $isCoparticipant || $sameDepartment || $ticket->getAssignee() === null;

            return match ($attribute) {
                self::VIEW, self::REPLY, self::INTERNAL_NOTE, self::CHANGE_STATUS, self::ASSIGN, self::EDIT => $canSee,
                default => false,
            };
        }

        // Standard USER
        $isParticipant = $isCreator || $isAssignee || $isCoparticipant;

        return match ($attribute) {
            self::VIEW, self::REPLY => $isParticipant,
            self::CHANGE_STATUS => $isAssignee || ($isCreator && $ticket->getStatus()->isClosed()), // Creator can reopen closed ticket
            self::INTERNAL_NOTE, self::EDIT, self::ASSIGN => false,
            default => false,
        };
    }

    private function isCoparticipant(Ticket $ticket, User $user): bool
    {
        foreach ($ticket->getCoparticipants() as $cop) {
            if ($cop->getId() !== null && $cop->getId() === $user->getId()) {
                return true;
            }
            if ($cop === $user) {
                return true;
            }
        }

        return false;
    }
}
