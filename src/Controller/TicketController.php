<?php

namespace App\Controller;

use App\Dto\TicketFilter;
use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\TicketPriority;
use App\Enum\TicketStatus;
use App\Form\MessageType;
use App\Form\TicketType;
use App\Repository\AuditLogRepository;
use App\Repository\CategoryRepository;
use App\Repository\MessageRepository;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use App\Security\Voter\TicketVoter;
use App\Service\TicketService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/tickets')]
class TicketController extends AbstractController
{
    public function __construct(
        private readonly TicketRepository $ticketRepository,
        private readonly CategoryRepository $categoryRepository,
        private readonly UserRepository $userRepository,
        private readonly MessageRepository $messageRepository,
        private readonly AuditLogRepository $auditLogRepository,
        private readonly TicketService $ticketService,
    ) {
    }

    #[Route('', name: 'app_ticket_index', methods: ['GET'])]
    public function index(Request $request, #[CurrentUser] User $user): Response
    {
        $filter = TicketFilter::fromArray($request->query->all());
        $page = max(1, $request->query->getInt('page', 1));
        $result = $this->ticketRepository->search($filter, $user, $page, 15);

        return $this->render('ticket/index.html.twig', [
            'tickets' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'filter' => $filter,
            'queryParams' => $filter->toQueryParams(),
            'statuses' => TicketStatus::cases(),
            'priorities' => TicketPriority::cases(),
            'categories' => $this->categoryRepository->findActiveOrdered(),
            'agents' => $this->userRepository->findActiveAgents(),
        ]);
    }

    #[Route('/new', name: 'app_ticket_new', methods: ['GET', 'POST'])]
    public function new(Request $request, #[CurrentUser] User $user): Response
    {
        $ticket = new Ticket();
        $form = $this->createForm(TicketType::class, $ticket);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $attachment */
            $attachment = $form->get('attachment')->getData();
            try {
                $this->ticketService->create($ticket, $user, $attachment);
                $this->addFlash('success', sprintf('Chamado #%d aberto com sucesso!', (int) $ticket->getId()));

                return $this->redirectToRoute('app_ticket_show', ['id' => $ticket->getId()]);
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('ticket/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_ticket_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Ticket $ticket): Response
    {
        $this->denyAccessUnlessGranted(TicketVoter::VIEW, $ticket);

        $includeInternal = $this->isGranted(TicketVoter::INTERNAL_NOTE, $ticket);
        $messages = $this->messageRepository->findForTicket($ticket, $includeInternal);
        $timeline = $this->auditLogRepository->findForEntity('ticket', (int) $ticket->getId());

        $messageForm = $this->createForm(MessageType::class, null, [
            'action' => $this->generateUrl('app_ticket_message_create', ['id' => $ticket->getId()]),
            'can_add_internal_note' => $includeInternal,
        ]);

        return $this->render('ticket/show.html.twig', [
            'ticket' => $ticket,
            'messages' => $messages,
            'timeline' => $timeline,
            'messageForm' => $messageForm,
            'statuses' => TicketStatus::cases(),
            'priorities' => TicketPriority::cases(),
            'categories' => $this->categoryRepository->findActiveOrdered(),
            'agents' => $this->userRepository->findActiveAgents(),
        ]);
    }

    #[Route('/{id}/status', name: 'app_ticket_status', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function updateStatus(Ticket $ticket, Request $request, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(TicketVoter::CHANGE_STATUS, $ticket);

        if (!$this->isCsrfTokenValid('ticket_status_' . $ticket->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $newStatus = TicketStatus::tryFrom((string) $request->request->get('status'));
        if ($newStatus === null) {
            $this->addFlash('danger', 'Status inválido.');

            return $this->redirectToRoute('app_ticket_show', ['id' => $ticket->getId()]);
        }

        try {
            $this->ticketService->changeStatus($ticket, $newStatus, $user);
            $this->addFlash('success', 'Status atualizado para "' . $newStatus->label() . '".');
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_ticket_show', ['id' => $ticket->getId()]);
    }

    #[Route('/{id}/update', name: 'app_ticket_update', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function updateDetails(Ticket $ticket, Request $request, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(TicketVoter::EDIT, $ticket);

        if (!$this->isCsrfTokenValid('ticket_update_' . $ticket->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $priority = TicketPriority::tryFrom((string) $request->request->get('priority'));
        $categoryId = $request->request->get('category');
        $category = is_numeric($categoryId) && (int) $categoryId > 0
            ? $this->categoryRepository->find((int) $categoryId)
            : null;

        $assigneeId = $request->request->get('assignee');
        $assignee = is_numeric($assigneeId) && (int) $assigneeId > 0
            ? $this->userRepository->find((int) $assigneeId)
            : null;

        $this->ticketService->updateDetails(
            $ticket,
            $user,
            $priority,
            $category,
            $assignee,
            $this->isGranted(TicketVoter::ASSIGN, $ticket),
            true
        );

        $this->addFlash('success', 'Detalhes do chamado atualizados.');

        return $this->redirectToRoute('app_ticket_show', ['id' => $ticket->getId()]);
    }

    #[Route('/{id}/delete', name: 'app_ticket_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Ticket $ticket, Request $request, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(TicketVoter::DELETE, $ticket);

        if (!$this->isCsrfTokenValid('ticket_delete_' . $ticket->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $this->ticketService->delete($ticket, $user);
        $this->addFlash('success', 'Chamado excluído permanentemente.');

        return $this->redirectToRoute('app_ticket_index');
    }
}
