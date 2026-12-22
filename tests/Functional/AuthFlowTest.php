<?php

namespace App\Tests\Functional;

use App\DataFixtures\AppFixtures;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AuthFlowTest extends WebTestCase
{
    public function testLoginSuccessAndLogout(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/login');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Entrar')->form([
            '_username' => 'admin@helpdesk.local',
            '_password' => AppFixtures::DEFAULT_PASSWORD,
        ]);
        $client->submit($form);
        $this->assertResponseRedirects('/');
        $client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Dashboard');

        // Logout with CSRF form
        $logoutCrawler = $client->getCrawler();
        $logoutForm = $logoutCrawler->selectButton('Sair')->form();
        $client->submit($logoutForm);
        $this->assertResponseRedirects('/login');
    }

    public function testLoginFailureWithWrongPassword(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/login');

        $form = $crawler->selectButton('Entrar')->form([
            '_username' => 'usuario@helpdesk.local',
            '_password' => 'WrongPassword123',
        ]);
        $client->submit($form);
        $this->assertResponseRedirects('/login');
        $client->followRedirect();
        $this->assertSelectorExists('.alert-danger');
    }

    public function testInactiveUserIsBlocked(): void
    {
        $client = static::createClient();
        /** @var UserRepository $repo */
        $repo = static::getContainer()->get(UserRepository::class);
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $user = $repo->findOneBy(['email' => 'usuario@helpdesk.local']);
        $this->assertInstanceOf(User::class, $user);
        $user->setIsActive(false);
        $em->flush();

        $crawler = $client->request('GET', '/login');
        $form = $crawler->selectButton('Entrar')->form([
            '_username' => 'usuario@helpdesk.local',
            '_password' => AppFixtures::DEFAULT_PASSWORD,
        ]);
        $client->submit($form);
        $this->assertResponseRedirects('/login');
        $client->followRedirect();
        $this->assertStringContainsString('desativada', (string) $client->getResponse()->getContent());
    }

    public function testResetPasswordSendsEmail(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/reset-password');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Enviar link de redefinição')->form([
            'reset_password_request_form[email]' => 'usuario@helpdesk.local',
        ]);
        $client->submit($form);
        $this->assertResponseRedirects('/reset-password/check-email');
        $this->assertEmailCount(1);

        $client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Verifique seu e-mail');
    }
}
