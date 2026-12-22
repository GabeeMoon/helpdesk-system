<?php

namespace App\Controller\Api\V1;

use App\Dto\Api\CreateTicketRequest;
use App\Dto\Api\UpdateTicketRequest;
use App\Dto\TicketFilter;
use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\TicketPriority;
use App\Enum\TicketStatus;
use App\Repository\CategoryRepository;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use App\Security\Voter\TicketVoter;
use App\Service\TicketService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/v1')]
class TicketApiController extends AbstractController
{
    public function __construct(
        private readonly TicketRepository $ticketRepository,
        private readonly CategoryRepository $categoryRepository,
        private readonly UserRepository $userRepository,
        private readonly TicketService $ticketService,
    ) {
    }

    #[Route('/me', name: 'api_v1_me', methods: ['GET'])]
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json($user, Response::HTTP_OK, [], ['groups' => ['user:read']]);
    }

    #[Route('/tickets', name: 'api_v1_tickets_index', methods: ['GET'])]
    public function index(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $filter = TicketFilter::fromArray($request->query->all());
        $page = max(1, $request->query->getInt('page', 1));
        $perPage = max(1, min(100, $request->query->getInt('perPage', 15)));
        $result = $this->ticketRepository->search($filter, $user, $page, $perPage);

        return $this->json([
            'data' => $result['items'],
            'meta' => [
                'total' => $result['total'],
                'page' => $result['page'],
                'perPage' => $result['perPage'],
                'pages' => $result['pages'],
            ],
        ], Response::HTTP_OK, [], ['groups' => ['ticket:read']]);
    }

    #[Route('/tickets/{id}', name: 'api_v1_tickets_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Ticket $ticket): JsonResponse
    {
        $this->denyAccessUnlessGranted(TicketVoter::VIEW, $ticket);

        return $this->json(['data' => $ticket], Response::HTTP_OK, [], ['groups' => ['ticket:read', 'ticket:detail']]);
    }

    #[Route('/tickets', name: 'api_v1_tickets_create', methods: ['POST'])]
    public function create(
        #[MapRequestPayload] CreateTicketRequest $payload,
        #[CurrentUser] User $user,
    ): JsonResponse {
        $ticket = (new Ticket())
            ->setSubject($payload->subject)
            ->setDescription($payload->description)
            ->setPriority(TicketPriority::from($payload->priority));

        if ($payload->categoryId !== null) {
            $category = $this->categoryRepository->find($payload->categoryId);
            if ($category === null) {
                return $this->json(['error' => 'not_found', 'message' => 'Categoria não encontrada.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $ticket->setCategory($category);
        }

        if ($payload->assigneeId !== null) {
            $assignee = $this->userRepository->find($payload->assigneeId);
            if ($assignee === null || !$assignee->isActive()) {
                return $this->json(['error' => 'not_found', 'message' => 'Responsável não encontrado.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $ticket->setAssignee($assignee);
        }

        $this->ticketService->create($ticket, $user);

        return $this->json(['data' => $ticket], Response::HTTP_CREATED, [], ['groups' => ['ticket:read', 'ticket:detail']]);
    }

    #[Route('/tickets/{id}', name: 'api_v1_tickets_patch', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function patch(
        Ticket $ticket,
        #[MapRequestPayload] UpdateTicketRequest $payload,
        #[CurrentUser] User $user,
    ): JsonResponse {
        if ($payload->status !== null) {
            $this->denyAccessUnlessGranted(TicketVoter::CHANGE_STATUS, $ticket);
            $newStatus = TicketStatus::from($payload->status);
            try {
                $this->ticketService->changeStatus($ticket, $newStatus, $user);
            } catch (\DomainException $e) {
                return $this->json(['error' => 'invalid_transition', 'message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        $wantsDetails = $payload->priority !== null || $payload->categoryId !== null || $payload->assigneeId !== null;
        if ($wantsDetails) {
            $this->denyAccessUnlessGranted(TicketVoter::EDIT, $ticket);

            $category = $payload->categoryId !== null ? $this->categoryRepository->find($payload->categoryId) : null;
            if ($payload->categoryId !== null && $category === null) {
                return $this->json(['error' => 'not_found', 'message' => 'Categoria não encontrada.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $assignee = $payload->assigneeId !== null ? $this->userRepository->find($payload->assigneeId) : null;
            if ($payload->assigneeId !== null && ($assignee === null || !$assignee->isActive())) {
                return $this->json(['error' => 'not_found', 'message' => 'Responsável não encontrado.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            if ($payload->assigneeId !== null) {
                $this->denyAccessUnlessGranted(TicketVoter::ASSIGN, $ticket);
            }

            $this->ticketService->updateDetails(
                $ticket,
                $user,
                $payload->priority !== null ? TicketPriority::from($payload->priority) : null,
                $category,
                $assignee,
                $payload->assigneeId !== null,
                $payload->categoryId !== null
            );
        }

        return $this->json(['data' => $ticket], Response::HTTP_OK, [], ['groups' => ['ticket:read', 'ticket:detail']]);
    }
}
