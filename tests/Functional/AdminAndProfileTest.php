<?php

namespace App\Tests\Functional;

use App\DataFixtures\AppFixtures;
use App\Entity\User;
use App\Repository\NotificationRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AdminAndProfileTest extends WebTestCase
{
    public function testAdminCrudCategoriesAndDepartments(): void
    {
        $client = static::createClient();
        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        $admin = $userRepo->findOneBy(['email' => 'admin@helpdesk.local']);
        $this->assertInstanceOf(User::class, $admin);
        $client->loginUser($admin);

        // Department CRUD
        $crawler = $client->request('GET', '/admin/departments/new');
        $this->assertResponseIsSuccessful();
        $form = $crawler->selectButton('Salvar')->form([
            'department[name]' => 'Logística Reversa',
            'department[description]' => 'Gestão de devoluções.',
        ]);
        $client->submit($form);
        $this->assertResponseRedirects('/admin/departments');
        $client->followRedirect();
        $this->assertStringContainsString('Logística Reversa', (string) $client->getResponse()->getContent());

        // Category CRUD
        $crawler = $client->request('GET', '/admin/categories/new');
        $this->assertResponseIsSuccessful();
        $form = $crawler->selectButton('Salvar')->form([
            'category[name]' => 'Telefonia VoIP',
            'category[isActive]' => '1',
        ]);
        $client->submit($form);
        $this->assertResponseRedirects('/admin/categories');
        $client->followRedirect();
        $this->assertStringContainsString('Telefonia VoIP', (string) $client->getResponse()->getContent());

        // Audit page
        $client->request('GET', '/admin/audit');
        $this->assertResponseIsSuccessful();
    }

    public function testProfileUpdatePasswordChangeAndTokenGeneration(): void
    {
        $client = static::createClient();
        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        $user = $userRepo->findOneBy(['email' => 'usuario@helpdesk.local']);
        $this->assertInstanceOf(User::class, $user);
        $client->loginUser($user);

        // Update name
        $crawler = $client->request('GET', '/profile');
        $this->assertResponseIsSuccessful();
        $profileForm = $crawler->selectButton('Salvar Alterações')->form([
            'profile[name]' => 'Mariana Atualizada',
        ]);
        $client->submit($profileForm);
        $this->assertResponseRedirects('/profile');
        $crawler = $client->followRedirect();
        $this->assertStringContainsString('Mariana Atualizada', (string) $client->getResponse()->getContent());

        // Change password
        $pwdForm = $crawler->selectButton('Atualizar Senha')->form([
            'change_password[currentPassword]' => AppFixtures::DEFAULT_PASSWORD,
            'change_password[newPassword][first]' => 'NovaSenha@456',
            'change_password[newPassword][second]' => 'NovaSenha@456',
        ]);
        $client->submit($pwdForm);
        $this->assertResponseRedirects('/profile');
        $crawler = $client->followRedirect();
        $this->assertStringContainsString('Senha alterada com sucesso', (string) $client->getResponse()->getContent());

        // Generate API token
        $tokenForm = $crawler->filter('form[action$="/api-token/generate"]')->form();
        $client->submit($tokenForm);
        $this->assertResponseRedirects('/profile');
        $client->followRedirect();
        $this->assertStringContainsString('hd_', (string) $client->getResponse()->getContent());
    }

    public function testNotificationsPollAndMarkAllRead(): void
    {
        $client = static::createClient();
        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        /** @var NotificationRepository $notifRepo */
        $notifRepo = static::getContainer()->get(NotificationRepository::class);

        $admin = $userRepo->findOneBy(['email' => 'admin@helpdesk.local']);
        $this->assertInstanceOf(User::class, $admin);
        $client->loginUser($admin);

        $client->request('GET', '/notifications/poll');
        $this->assertResponseIsSuccessful();
        $payload = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertIsArray($payload);
        $this->assertArrayHasKey('unreadCount', $payload);
        $this->assertArrayHasKey('items', $payload);

        $crawler = $client->request('GET', '/notifications');
        $this->assertResponseIsSuccessful();
        if ($notifRepo->countUnreadForUser($admin) > 0) {
            $client->submit($crawler->selectButton('Marcar todas como lidas')->form());
            $this->assertResponseRedirects('/notifications');
            $this->assertSame(0, $notifRepo->countUnreadForUser($admin));
        }
    }
}
