<?php

namespace App\Tests\Security;

use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\TicketPriority;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class SecurityHardeningTest extends WebTestCase
{
    #[DataProvider('provideProtectedRoutes')]
    public function testAnonymousUserRedirectedToLogin(string $path): void
    {
        $client = static::createClient();
        $client->request('GET', $path);
        $this->assertResponseRedirects('/login');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideProtectedRoutes(): iterable
    {
        yield 'dashboard' => ['/'];
        yield 'tickets' => ['/tickets'];
        yield 'ticket new' => ['/tickets/new'];
        yield 'profile' => ['/profile'];
        yield 'notifications' => ['/notifications'];
        yield 'admin users' => ['/admin/users'];
        yield 'admin categories' => ['/admin/categories'];
        yield 'admin departments' => ['/admin/departments'];
        yield 'admin audit' => ['/admin/audit'];
    }

    public function testStandardUserCannotAccessAdminRoutes(): void
    {
        $client = static::createClient();
        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        $user = $userRepo->findOneBy(['email' => 'usuario@helpdesk.local']);
        $this->assertInstanceOf(User::class, $user);
        $client->loginUser($user);

        foreach (['/admin/users', '/admin/categories', '/admin/departments', '/admin/audit'] as $path) {
            $client->request('GET', $path);
            $this->assertResponseStatusCodeSame(403, "Expected 403 on $path");
        }
    }

    public function testUserCannotViewForeignTicket(): void
    {
        $client = static::createClient();
        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $admin = $userRepo->findOneBy(['email' => 'admin@helpdesk.local']);
        $agent = $userRepo->findOneBy(['email' => 'agente@helpdesk.local']);
        $user = $userRepo->findOneBy(['email' => 'usuario@helpdesk.local']);
        $this->assertInstanceOf(User::class, $admin);
        $this->assertInstanceOf(User::class, $agent);
        $this->assertInstanceOf(User::class, $user);

        $foreignTicket = (new Ticket())
            ->setSubject('Chamado confidencial administrativo')
            ->setDescription('Não acessível por outros usuários.')
            ->setPriority(TicketPriority::MEDIUM)
            ->setCreator($admin)
            ->setAssignee($agent);
        $em->persist($foreignTicket);
        $em->flush();

        $client->loginUser($user);
        $client->request('GET', '/tickets/' . $foreignTicket->getId());
        $this->assertResponseStatusCodeSame(403);
    }

    public function testPostWithoutCsrfIsRejected(): void
    {
        $client = static::createClient();
        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        $admin = $userRepo->findOneBy(['email' => 'admin@helpdesk.local']);
        $this->assertInstanceOf(User::class, $admin);
        $client->loginUser($admin);

        $client->request('POST', '/notifications/read-all', ['_token' => 'invalid-csrf-token']);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testPhpUploadIsRejected(): void
    {
        $client = static::createClient();
        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        $admin = $userRepo->findOneBy(['email' => 'admin@helpdesk.local']);
        $this->assertInstanceOf(User::class, $admin);
        $client->loginUser($admin);

        $crawler = $client->request('GET', '/tickets/new');
        $tmpFile = tempnam(sys_get_temp_dir(), 'hd_php_') . '.php';
        file_put_contents($tmpFile, '<?php phpinfo();');
        $evil = new UploadedFile($tmpFile, 'shell.php', 'application/x-php', null, true);

        $form = $crawler->selectButton('Abrir Chamado')->form([
            'ticket[subject]' => 'Tentativa de upload PHP',
            'ticket[description]' => 'Teste de segurança.',
            'ticket[priority]' => 'LOW',
        ]);
        $form['ticket[attachment]'] = $evil;
        $client->submit($form);
        @unlink($tmpFile);

        $this->assertResponseStatusCodeSame(422);
    }

    public function testSecurityHeadersArePresent(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');
        $headers = $client->getResponse()->headers;

        $this->assertSame('nosniff', $headers->get('X-Content-Type-Options'));
        $this->assertSame('DENY', $headers->get('X-Frame-Options'));
        $this->assertSame('strict-origin-when-cross-origin', $headers->get('Referrer-Policy'));
        $this->assertNotNull($headers->get('Permissions-Policy'));
        $csp = (string) $headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("'nonce-", $csp);
    }

    public function testNonRootAdminCannotCreateRootUser(): void
    {
        $client = static::createClient();
        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        $admin = $userRepo->findOneBy(['email' => 'admin@helpdesk.local']);
        $this->assertInstanceOf(User::class, $admin);
        $client->loginUser($admin);

        $crawler = $client->request('GET', '/admin/users/new');
        $this->assertResponseIsSuccessful();
        $options = $crawler->filter('#user_admin_role option')->each(static fn ($node) => $node->attr('value'));
        $this->assertNotContains('ROOT', $options);
        $this->assertNotContains('ADMIN', $options);
    }

    public function testAdminCannotDeactivateSelf(): void
    {
        $client = static::createClient();
        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        $admin = $userRepo->findOneBy(['email' => 'admin@helpdesk.local']);
        $this->assertInstanceOf(User::class, $admin);
        $client->loginUser($admin);

        $client->request('POST', '/admin/users/' . $admin->getId() . '/toggle-active', ['_token' => 'any']);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testXssPayloadIsEscapedInTicketView(): void
    {
        $client = static::createClient();
        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $user = $userRepo->findOneBy(['email' => 'usuario@helpdesk.local']);
        $this->assertInstanceOf(User::class, $user);

        $payload = '<script>alert("xss-test")</script>';
        $ticket = (new Ticket())
            ->setSubject($payload)
            ->setDescription('Corpo com ' . $payload)
            ->setPriority(TicketPriority::LOW)
            ->setCreator($user);
        $em->persist($ticket);
        $em->flush();

        $client->loginUser($user);
        $client->request('GET', '/tickets/' . $ticket->getId());
        $this->assertResponseIsSuccessful();

        $html = (string) $client->getResponse()->getContent();
        $this->assertStringNotContainsString($payload, $html);
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;xss-test&quot;)&lt;/script&gt;', $html);
    }
}
