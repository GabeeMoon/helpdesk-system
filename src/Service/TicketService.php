<?php

namespace App\Service;

use App\Entity\Category;
use App\Entity\Message;
use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\TicketPriority;
use App\Enum\TicketStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class TicketService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FileUploader $fileUploader,
        private readonly NotificationService $notificationService,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    public function create(Ticket $ticket, User $creator, ?UploadedFile $attachment = null): Ticket
    {
        $ticket->setCreator($creator);
        $ticket->setStatus(TicketStatus::CREATED);
        $ticket->recomputeDueAt();

        $this->em->persist($ticket);

        if ($attachment !== null) {
            $storedAttachment = $this->fileUploader->uploadAttachment($attachment);
            $initialMessage = (new Message())
                ->setTicket($ticket)
                ->setAuthor($creator)
                ->setBody('Anexo enviado na abertura do chamado.');
            $initialMessage->addAttachment($storedAttachment);
            $this->em->persist($initialMessage);
        }

        $this->em->flush();

        $this->auditLogger->log('ticket.created', 'ticket', $ticket->getId(), [
            'subject' => $ticket->getSubject(),
            'priority' => $ticket->getPriority()->value,
            'assignee' => $ticket->getAssignee()?->getEmail(),
        ], $creator);

        $this->notificationService->notifyTicketAssigned($ticket, $creator);
        $this->em->flush();

        return $ticket;
    }

    /**
     * @param list<UploadedFile> $attachments
     */
    public function addMessage(
        Ticket $ticket,
        User $author,
        ?string $body,
        array $attachments = [],
        bool $isInternal = false,
    ): Message {
        $trimmed = $body !== null ? trim($body) : '';
        if ($trimmed === '' && count($attachments) === 0) {
            throw new \InvalidArgumentException('Envie uma mensagem ou pelo menos um anexo.');
        }

        $message = (new Message())
            ->setTicket($ticket)
            ->setAuthor($author)
            ->setBody($trimmed !== '' ? $trimmed : null)
            ->setIsInternal($isInternal);

        foreach ($attachments as $file) {
            $message->addAttachment($this->fileUploader->uploadAttachment($file));
        }

        $ticket->setUpdatedAt(new \DateTimeImmutable());

        // Auto-transition to ANSWERED when an agent/admin publicly replies to a CREATED/IN_ANALYSIS ticket
        if (!$isInternal && $author->getId() !== $ticket->getCreator()->getId()
            && in_array($ticket->getStatus(), [TicketStatus::CREATED, TicketStatus::IN_ANALYSIS], true)
        ) {
            $ticket->setStatus(TicketStatus::ANSWERED);
        }

        $this->em->persist($message);
        $this->auditLogger->log(
            $isInternal ? 'ticket.internal_note' : 'ticket.replied',
            'ticket',
            $ticket->getId(),
            ['attachments' => count($attachments)],
            $author
        );
        $this->notificationService->notifyTicketReply($ticket, $author, $isInternal);
        $this->em->flush();

        return $message;
    }

    public function changeStatus(Ticket $ticket, TicketStatus $newStatus, User $actor): void
    {
        $oldStatus = $ticket->getStatus();
        if ($oldStatus === $newStatus) {
            return;
        }

        if (!$oldStatus->canTransitionTo($newStatus)) {
            throw new \DomainException(sprintf(
                'Transição de status inválida: %s → %s.',
                $oldStatus->label(),
                $newStatus->label()
            ));
        }

        $ticket->setStatus($newStatus);
        $ticket->setUpdatedAt(new \DateTimeImmutable());

        $this->auditLogger->log('ticket.status_changed', 'ticket', $ticket->getId(), [
            'from' => $oldStatus->value,
            'to' => $newStatus->value,
        ], $actor);
        $this->notificationService->notifyStatusChanged($ticket, $actor);
        $this->em->flush();
    }

    public function updateDetails(
        Ticket $ticket,
        User $actor,
        ?TicketPriority $priority = null,
        ?Category $category = null,
        ?User $assignee = null,
        bool $changeAssignee = false,
        bool $changeCategory = false,
    ): void {
        $changes = [];

        if ($priority !== null && $priority !== $ticket->getPriority()) {
            $changes['priority'] = ['from' => $ticket->getPriority()->value, 'to' => $priority->value];
            $ticket->setPriority($priority);
        }

        if ($changeCategory && $category?->getId() !== $ticket->getCategory()?->getId()) {
            $changes['category'] = [
                'from' => $ticket->getCategory()?->getName(),
                'to' => $category?->getName(),
            ];
            $ticket->setCategory($category);
        }

        $assigneeChanged = false;
        if ($changeAssignee && $assignee?->getId() !== $ticket->getAssignee()?->getId()) {
            $changes['assignee'] = [
                'from' => $ticket->getAssignee()?->getName(),
                'to' => $assignee?->getName(),
            ];
            $ticket->setAssignee($assignee);
            $assigneeChanged = true;
        }

        if ($changes === []) {
            return;
        }

        $ticket->setUpdatedAt(new \DateTimeImmutable());
        $this->auditLogger->log(
            $assigneeChanged ? 'ticket.assigned' : 'ticket.updated',
            'ticket',
            $ticket->getId(),
            $changes,
            $actor
        );

        if ($assigneeChanged) {
            $this->notificationService->notifyTicketAssigned($ticket, $actor);
        }

        $this->em->flush();
    }

    public function delete(Ticket $ticket, User $actor): void
    {
        $ticketId = $ticket->getId();
        $subject = $ticket->getSubject();

        foreach ($ticket->getMessages() as $message) {
            foreach ($message->getAttachments() as $attachment) {
                $this->fileUploader->removeAttachmentFile($attachment->getStoredName());
            }
        }

        $this->em->remove($ticket);
        $this->auditLogger->log('ticket.deleted', 'ticket', $ticketId, ['subject' => $subject], $actor);
        $this->em->flush();
    }
}
