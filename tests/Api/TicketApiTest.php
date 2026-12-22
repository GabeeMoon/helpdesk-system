<?php

namespace App\Tests\Api;

use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\TicketPriority;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class TicketApiTest extends WebTestCase
{
    public function testUnauthorizedWithoutToken(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/tickets');
        $this->assertResponseStatusCodeSame(401);
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertSame('unauthorized', $data['error'] ?? null);
    }

    public function testUnauthorizedWithInvalidToken(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/me', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer invalid_token_value',
        ]);
        $this->assertResponseStatusCodeSame(401);
    }

    public function testApiHappyPathsAndValidationError(): void
    {
        $client = static::createClient();
        $token = $this->assignApiToken('admin@helpdesk.local');
        $headers = [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
            'CONTENT_TYPE' => 'application/json',
        ];

        // GET /me
        $client->request('GET', '/api/v1/me', [], [], $headers);
        $this->assertResponseIsSuccessful();
        $me = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertSame('admin@helpdesk.local', $me['email'] ?? null);

        // GET /tickets
        $client->request('GET', '/api/v1/tickets?perPage=5', [], [], $headers);
        $this->assertResponseIsSuccessful();
        $list = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertCount(5, $list['data']);
        $this->assertArrayHasKey('meta', $list);

        // POST /tickets (validation error -> 422 JSON)
        $client->request('POST', '/api/v1/tickets', [], [], $headers, json_encode(['subject' => 'a'], JSON_THROW_ON_ERROR));
        $this->assertResponseStatusCodeSame(422);
        $err = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertSame('validation_failed', $err['error'] ?? null);
        $this->assertArrayHasKey('violations', $err);

        // POST /tickets (valid)
        $client->request('POST', '/api/v1/tickets', [], [], $headers, json_encode([
            'subject' => 'Chamado criado via REST API',
            'description' => 'Teste automatizado de criação pela API v1.',
            'priority' => 'HIGH',
        ], JSON_THROW_ON_ERROR));
        $this->assertResponseStatusCodeSame(201);
        $created = json_decode((string) $client->getResponse()->getContent(), true);
        $ticketId = (int) $created['data']['id'];

        // GET /tickets/{id}
        $client->request('GET', '/api/v1/tickets/' . $ticketId, [], [], $headers);
        $this->assertResponseIsSuccessful();

        // PATCH /tickets/{id}
        $client->request('PATCH', '/api/v1/tickets/' . $ticketId, [], [], $headers, json_encode([
            'status' => 'IN_ANALYSIS',
            'priority' => 'URGENT',
        ], JSON_THROW_ON_ERROR));
        $this->assertResponseIsSuccessful();
        $patched = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertSame('IN_ANALYSIS', $patched['data']['status'] ?? null);
        $this->assertSame('URGENT', $patched['data']['priority'] ?? null);

        // POST + GET /tickets/{id}/messages
        $client->request('POST', "/api/v1/tickets/{$ticketId}/messages", [], [], $headers, json_encode([
            'body' => 'Resposta via API.',
        ], JSON_THROW_ON_ERROR));
        $this->assertResponseStatusCodeSame(201);

        $client->request('GET', "/api/v1/tickets/{$ticketId}/messages", [], [], $headers);
        $this->assertResponseIsSuccessful();
        $msgs = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertCount(1, $msgs['data']);
    }

    public function testApiUserCannotAccessForeignTicket(): void
    {
        $client = static::createClient();
        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $admin = $userRepo->findOneBy(['email' => 'admin@helpdesk.local']);
        $agent = $userRepo->findOneBy(['email' => 'agente@helpdesk.local']);
        $this->assertInstanceOf(User::class, $admin);
        $this->assertInstanceOf(User::class, $agent);

        $ticket = (new Ticket())
            ->setSubject('Privado API')
            ->setDescription('Somente admin/agente.')
            ->setPriority(TicketPriority::LOW)
            ->setCreator($admin)
            ->setAssignee($agent);
        $em->persist($ticket);
        $em->flush();

        $token = $this->assignApiToken('usuario@helpdesk.local');
        $client->request('GET', '/api/v1/tickets/' . $ticket->getId(), [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ]);
        $this->assertResponseStatusCodeSame(403);
    }

    private function assignApiToken(string $email): string
    {
        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $user = $userRepo->findOneBy(['email' => $email]);
        $this->assertInstanceOf(User::class, $user);
        $plain = 'hd_test_' . bin2hex(random_bytes(16));
        $user->setApiTokenHash(hash('sha256', $plain));
        $em->flush();

        return $plain;
    }
}
