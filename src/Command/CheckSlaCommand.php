<?php

namespace App\Command;

use App\Repository\TicketRepository;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:sla:check',
    description: 'Verifica chamados com SLA vencido e notifica o responsável uma única vez.',
)]
class CheckSlaCommand extends Command
{
    public function __construct(
        private readonly TicketRepository $ticketRepository,
        private readonly NotificationService $notificationService,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $now = new \DateTimeImmutable();
        $overdueTickets = $this->ticketRepository->findOverdueUnnotified($now);

        foreach ($overdueTickets as $ticket) {
            $this->notificationService->notifySlaOverdue($ticket);
            $ticket->setSlaNotifiedAt($now);
        }

        if (count($overdueTickets) > 0) {
            $this->em->flush();
        }

        $io->success(sprintf('%d chamado(s) com SLA vencido notificado(s).', count($overdueTickets)));

        return Command::SUCCESS;
    }
}
