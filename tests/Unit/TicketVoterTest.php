<?php

namespace App\Tests\Unit;

use App\Entity\Department;
use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\UserRole;
use App\Security\Voter\TicketVoter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class TicketVoterTest extends TestCase
{
    #[DataProvider('provideMatrix')]
    public function testVoterMatrix(UserRole $role, string $relation, string $attribute, bool $expected): void
    {
        $dept = self::createEntityWithId(Department::class, 10);
        $actor = self::createUserWithId(1, $role, $dept);
        $other = self::createUserWithId(2, UserRole::USER, null);

        $ticket = new Ticket();
        $ticket->setCreator($relation === 'creator' ? $actor : $other);
        $ticket->setAssignee($relation === 'assignee' ? $actor : $other);
        if ($relation === 'coparticipant') {
            $ticket->addCoparticipant($actor);
        }

        $token = new UsernamePasswordToken($actor, 'main', $actor->getRoles());
        $voter = new TicketVoter();

        $decision = $voter->vote($token, $ticket, [$attribute]);
        $this->assertSame($expected ? VoterInterface::ACCESS_GRANTED : VoterInterface::ACCESS_DENIED, $decision);
    }

    /**
     * @return iterable<string, array{UserRole, string, string, bool}>
     */
    public static function provideMatrix(): iterable
    {
        // ROOT can do anything
        yield 'root stranger delete' => [UserRole::ROOT, 'stranger', TicketVoter::DELETE, true];
        yield 'root stranger view' => [UserRole::ROOT, 'stranger', TicketVoter::VIEW, true];

        // ADMIN can do anything except DELETE
        yield 'admin stranger view' => [UserRole::ADMIN, 'stranger', TicketVoter::VIEW, true];
        yield 'admin stranger edit' => [UserRole::ADMIN, 'stranger', TicketVoter::EDIT, true];
        yield 'admin stranger delete denied' => [UserRole::ADMIN, 'stranger', TicketVoter::DELETE, false];

        // AGENT
        yield 'agent assignee view' => [UserRole::AGENT, 'assignee', TicketVoter::VIEW, true];
        yield 'agent assignee internal note' => [UserRole::AGENT, 'assignee', TicketVoter::INTERNAL_NOTE, true];
        yield 'agent stranger view denied' => [UserRole::AGENT, 'stranger', TicketVoter::VIEW, false];
        yield 'agent coparticipant reply' => [UserRole::AGENT, 'coparticipant', TicketVoter::REPLY, true];
        yield 'agent delete denied' => [UserRole::AGENT, 'creator', TicketVoter::DELETE, false];

        // USER
        yield 'user creator view' => [UserRole::USER, 'creator', TicketVoter::VIEW, true];
        yield 'user creator reply' => [UserRole::USER, 'creator', TicketVoter::REPLY, true];
        yield 'user creator internal note denied' => [UserRole::USER, 'creator', TicketVoter::INTERNAL_NOTE, false];
        yield 'user creator edit denied' => [UserRole::USER, 'creator', TicketVoter::EDIT, false];
        yield 'user coparticipant view' => [UserRole::USER, 'coparticipant', TicketVoter::VIEW, true];
        yield 'user stranger view denied' => [UserRole::USER, 'stranger', TicketVoter::VIEW, false];
        yield 'user stranger reply denied' => [UserRole::USER, 'stranger', TicketVoter::REPLY, false];
        yield 'user assignee status change' => [UserRole::USER, 'assignee', TicketVoter::CHANGE_STATUS, true];
    }

    private static function createUserWithId(int $id, UserRole $role, ?Department $dept): User
    {
        $user = (new User())
            ->setName('User ' . $id)
            ->setEmail("user{$id}@test.local")
            ->setRole($role)
            ->setDepartment($dept)
            ->setIsActive(true);
        $ref = new \ReflectionProperty(User::class, 'id');
        $ref->setValue($user, $id);

        return $user;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private static function createEntityWithId(string $class, int $id): object
    {
        $entity = new $class();
        $ref = new \ReflectionProperty($class, 'id');
        $ref->setValue($entity, $id);

        return $entity;
    }
}
