<?php

namespace App\Tests\Security;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class LoginThrottlingTest extends WebTestCase
{
    public function testLoginThrottlesAfterFiveFailures(): void
    {
        $client = static::createClient();
        /** @var CacheItemPoolInterface $pool */
        $pool = static::getContainer()->get('cache.rate_limiter');
        $pool->clear();

        $lastMessage = '';
        for ($i = 0; $i < 6; ++$i) {
            $crawler = $client->request('GET', '/login');
            $form = $crawler->selectButton('Entrar')->form([
                '_username' => 'throttle@helpdesk.local',
                '_password' => 'wrong-' . $i,
            ]);
            $client->submit($form);
            $this->assertResponseRedirects('/login');
            $crawler = $client->followRedirect();
            $lastMessage = $crawler->filter('.alert-danger')->text('');
        }

        $pool->clear();
        $this->assertStringContainsString('Too many failed login attempts', $lastMessage);
    }
}
