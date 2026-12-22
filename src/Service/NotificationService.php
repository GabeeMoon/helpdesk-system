<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\Ticket;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class NotificationService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function notify(User $recipient, string $message, ?string $link = null): Notification
    {
        $notification = (new Notification())
            ->setUser($recipient)
            ->setMessage(mb_substr($message, 0, 255))
            ->setLink($link);

        $this->em->persist($notification);

        return $notification;
    }

    public function notifyTicketAssigned(Ticket $ticket, ?User $actor = null): void
    {
        $assignee = $ticket->getAssignee();
        if ($assignee === null) {
            return;
        }
        if ($actor !== null && $assignee->getId() === $actor->getId()) {
            return;
        }

        $this->notify(
            $assignee,
            sprintf('Chamado #%d atribuído a você: %s', (int) $ticket->getId(), $ticket->getSubject()),
            '/tickets/' . $ticket->getId()
        );
    }

    public function notifyTicketReply(Ticket $ticket, User $author, bool $isInternal): void
    {
        $recipients = [];
        if (!$isInternal) {
            $recipients[$ticket->getCreator()->getId() ?? 0] = $ticket->getCreator();
            foreach ($ticket->getCoparticipants() as $cop) {
                $recipients[$cop->getId() ?? 0] = $cop;
            }
        }
        if ($ticket->getAssignee() !== null) {
            $recipients[$ticket->getAssignee()->getId() ?? 0] = $ticket->getAssignee();
        }

        $label = $isInternal ? 'Nova nota interna' : 'Nova resposta';
        foreach ($recipients as $recipient) {
            if ($recipient->getId() === $author->getId()) {
                continue;
            }
            $this->notify(
                $recipient,
                sprintf('%s no chamado #%d por %s', $label, (int) $ticket->getId(), $author->getName()),
                '/tickets/' . $ticket->getId()
            );
        }
    }

    public function notifyStatusChanged(Ticket $ticket, User $actor): void
    {
        $recipients = [];
        $recipients[$ticket->getCreator()->getId() ?? 0] = $ticket->getCreator();
        if ($ticket->getAssignee() !== null) {
            $recipients[$ticket->getAssignee()->getId() ?? 0] = $ticket->getAssignee();
        }

        foreach ($recipients as $recipient) {
            if ($recipient->getId() === $actor->getId()) {
                continue;
            }
            $this->notify(
                $recipient,
                sprintf('Chamado #%d atualizado para "%s"', (int) $ticket->getId(), $ticket->getStatus()->label()),
                '/tickets/' . $ticket->getId()
            );
        }
    }

    public function notifySlaOverdue(Ticket $ticket): void
    {
        $target = $ticket->getAssignee() ?? $ticket->getCreator();
        $this->notify(
            $target,
            sprintf('SLA vencido no chamado #%d: %s', (int) $ticket->getId(), $ticket->getSubject()),
            '/tickets/' . $ticket->getId()
        );
    }
}
