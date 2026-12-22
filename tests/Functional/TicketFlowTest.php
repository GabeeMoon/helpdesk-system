<?php

namespace App\Tests\Functional;

use App\Entity\AuditLog;
use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\TicketStatus;
use App\Repository\AuditLogRepository;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class TicketFlowTest extends WebTestCase
{
    public function testCreateSearchReplyWithAttachmentAndStatusChange(): void
    {
        $client = static::createClient();
        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        $admin = $userRepo->findOneBy(['email' => 'admin@helpdesk.local']);
        $this->assertInstanceOf(User::class, $admin);
        $client->loginUser($admin);

        // 1. Create a ticket
        $crawler = $client->request('GET', '/tickets/new');
        $this->assertResponseIsSuccessful();

        $uniqueSubject = 'Falha única no servidor de impressão ' . bin2hex(random_bytes(3));
        $form = $crawler->selectButton('Abrir Chamado')->form([
            'ticket[subject]' => $uniqueSubject,
            'ticket[description]' => 'Impressora não responde na rede interna.',
            'ticket[priority]' => 'HIGH',
        ]);
        $client->submit($form);
        $this->assertResponseRedirects();
        $showCrawler = $client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', $uniqueSubject);

        /** @var TicketRepository $ticketRepo */
        $ticketRepo = static::getContainer()->get(TicketRepository::class);
        $ticket = $ticketRepo->findOneBy(['subject' => $uniqueSubject]);
        $this->assertInstanceOf(Ticket::class, $ticket);
        $ticketId = (int) $ticket->getId();

        // 2. Reply with valid attachment
        $tmpFile = tempnam(sys_get_temp_dir(), 'hd_att_') . '.txt';
        file_put_contents($tmpFile, 'log de diagnóstico do chamado');
        $uploaded = new UploadedFile($tmpFile, 'diagnostico.txt', 'text/plain', null, true);

        $csrfToken = (string) $showCrawler->filter('input[name="message[_token]"]')->attr('value');
        $client->request(
            'POST',
            '/tickets/' . $ticketId . '/messages',
            [
                'message' => [
                    'body' => 'Segue log de diagnóstico em anexo.',
                    '_token' => $csrfToken,
                ],
            ],
            [
                'message' => [
                    'attachments' => [$uploaded],
                ],
            ]
        );
        $this->assertResponseRedirects('/tickets/' . $ticketId);
        $client->followRedirect();
        $this->assertStringContainsString('diagnostico.txt', (string) $client->getResponse()->getContent());

        @unlink($tmpFile);

        // 3. Change status to IN_ANALYSIS
        $statusForm = $client->getCrawler()->filter('form[action$="/status"]')->form([
            'status' => TicketStatus::IN_ANALYSIS->value,
        ]);
        $client->submit($statusForm);
        $this->assertResponseRedirects('/tickets/' . $ticketId);

        // 4. Search finds the created ticket
        $client->request('GET', '/tickets', ['q' => $uniqueSubject]);
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($uniqueSubject, (string) $client->getResponse()->getContent());

        // 5. Audit log recorded creation, reply, and status change
        /** @var AuditLogRepository $auditRepo */
        $auditRepo = static::getContainer()->get(AuditLogRepository::class);
        $logs = $auditRepo->findForEntity('ticket', $ticketId);
        $actions = array_map(static fn (AuditLog $l): string => $l->getAction(), $logs);
        $this->assertContains('ticket.created', $actions);
        $this->assertContains('ticket.replied', $actions);
        $this->assertContains('ticket.status_changed', $actions);
    }

    public function testTicketPaginationAndFilter(): void
    {
        $client = static::createClient();
        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        $admin = $userRepo->findOneBy(['email' => 'admin@helpdesk.local']);
        $this->assertInstanceOf(User::class, $admin);
        $client->loginUser($admin);

        // 30 seeded tickets at 15 per page -> page 2 exists
        $client->request('GET', '/tickets', ['page' => 2]);
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('.pagination');

        $client->request('GET', '/tickets', ['overdue' => '1']);
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Somente SLA vencido', (string) $client->getResponse()->getContent());
    }
}
