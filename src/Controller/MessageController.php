<?php

namespace App\Controller;

use App\Entity\Ticket;
use App\Entity\User;
use App\Form\MessageType;
use App\Security\Voter\TicketVoter;
use App\Service\TicketService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

class MessageController extends AbstractController
{
    #[Route('/tickets/{id}/messages', name: 'app_ticket_message_create', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function create(
        Ticket $ticket,
        Request $request,
        TicketService $ticketService,
        #[CurrentUser] User $user,
    ): Response {
        $this->denyAccessUnlessGranted(TicketVoter::REPLY, $ticket);

        $canInternal = $this->isGranted(TicketVoter::INTERNAL_NOTE, $ticket);
        $form = $this->createForm(MessageType::class, null, [
            'can_add_internal_note' => $canInternal,
        ]);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            $errors = [];
            foreach ($form->getErrors(true) as $error) {
                $errors[] = $error->getMessage();
            }
            $this->addFlash('danger', $errors !== [] ? implode(' ', $errors) : 'Dados inválidos ao enviar a mensagem.');

            return $this->redirectToRoute('app_ticket_show', ['id' => $ticket->getId()]);
        }

        $body = $form->get('body')->getData();
        /** @var list<UploadedFile> $files */
        $files = $form->get('attachments')->getData() ?? [];
        $isInternal = $canInternal && (bool) $form->get('isInternal')->getData();

        try {
            $ticketService->addMessage($ticket, $user, is_string($body) ? $body : null, $files, $isInternal);
            $this->addFlash('success', $isInternal ? 'Nota interna registrada.' : 'Resposta enviada.');
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_ticket_show', ['id' => $ticket->getId()]);
    }
}
