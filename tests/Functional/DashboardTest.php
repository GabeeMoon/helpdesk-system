<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Repository\UserRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class DashboardTest extends WebTestCase
{
    #[DataProvider('provideUsers')]
    public function testDashboardRendersPerRole(string $email, bool $expectsAdminMenu): void
    {
        $client = static::createClient();
        /** @var UserRepository $repo */
        $repo = static::getContainer()->get(UserRepository::class);
        $user = $repo->findOneBy(['email' => $email]);
        $this->assertInstanceOf(User::class, $user);

        $client->loginUser($user);
        $client->request('GET', '/');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Dashboard');
        $this->assertSelectorExists('canvas[data-charts-type-value="trend"]');
        $this->assertSelectorExists('canvas[data-charts-type-value="status"]');
        $this->assertSelectorExists('canvas[data-charts-type-value="category"]');

        $content = (string) $client->getResponse()->getContent();
        if ($expectsAdminMenu) {
            $this->assertStringContainsString('/admin/users', $content);
        } else {
            $this->assertStringNotContainsString('/admin/users', $content);
        }
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function provideUsers(): iterable
    {
        yield 'root' => ['root@helpdesk.local', true];
        yield 'admin' => ['admin@helpdesk.local', true];
        yield 'agent' => ['agente@helpdesk.local', false];
        yield 'user' => ['usuario@helpdesk.local', false];
    }
}
