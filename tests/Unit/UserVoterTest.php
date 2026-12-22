<?php

namespace App\Tests\Unit;

use App\Entity\User;
use App\Enum\UserRole;
use App\Security\Voter\UserVoter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class UserVoterTest extends TestCase
{
    #[DataProvider('provideMatrix')]
    public function testVoterMatrix(UserRole $actorRole, UserRole $targetRole, bool $isSelf, string $attribute, bool $expected): void
    {
        $actor = self::userWithId(1, $actorRole);
        $target = $isSelf ? $actor : self::userWithId(2, $targetRole);
        $token = new UsernamePasswordToken($actor, 'main', $actor->getRoles());

        $voter = new UserVoter();
        $decision = $voter->vote($token, $target, [$attribute]);
        $this->assertSame($expected ? VoterInterface::ACCESS_GRANTED : VoterInterface::ACCESS_DENIED, $decision);
    }

    /**
     * @return iterable<string, array{UserRole, UserRole, bool, string, bool}>
     */
    public static function provideMatrix(): iterable
    {
        yield 'admin cannot deactivate self' => [UserRole::ADMIN, UserRole::ADMIN, true, UserVoter::TOGGLE_ACTIVE, false];
        yield 'root cannot deactivate self' => [UserRole::ROOT, UserRole::ROOT, true, UserVoter::TOGGLE_ACTIVE, false];
        yield 'admin cannot demote self' => [UserRole::ADMIN, UserRole::ADMIN, true, UserVoter::ASSIGN_ROLE, false];
        yield 'admin cannot toggle root' => [UserRole::ADMIN, UserRole::ROOT, false, UserVoter::TOGGLE_ACTIVE, false];
        yield 'admin can toggle agent' => [UserRole::ADMIN, UserRole::AGENT, false, UserVoter::TOGGLE_ACTIVE, true];
        yield 'root can edit admin' => [UserRole::ROOT, UserRole::ADMIN, false, UserVoter::EDIT, true];
        yield 'root can assign role to admin' => [UserRole::ROOT, UserRole::ADMIN, false, UserVoter::ASSIGN_ROLE, true];
        yield 'agent cannot edit user' => [UserRole::AGENT, UserRole::USER, false, UserVoter::EDIT, false];
        yield 'user cannot edit anyone' => [UserRole::USER, UserRole::USER, false, UserVoter::EDIT, false];
    }

    private static function userWithId(int $id, UserRole $role): User
    {
        $user = (new User())
            ->setName('U' . $id)
            ->setEmail("u{$id}@test.local")
            ->setRole($role)
            ->setIsActive(true);
        $ref = new \ReflectionProperty(User::class, 'id');
        $ref->setValue($user, $id);

        return $user;
    }
}
