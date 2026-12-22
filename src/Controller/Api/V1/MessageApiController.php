<?php

namespace App\Controller\Api\V1;

use App\Dto\Api\CreateMessageRequest;
use App\Entity\Ticket;
use App\Entity\User;
use App\Repository\MessageRepository;
use App\Security\Voter\TicketVoter;
use App\Service\TicketService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/v1/tickets/{id}/messages', requirements: ['id' => '\d+'])]
class MessageApiController extends AbstractController
{
    public function __construct(
        private readonly MessageRepository $messageRepository,
        private readonly TicketService $ticketService,
    ) {
    }

    #[Route('', name: 'api_v1_messages_index', methods: ['GET'])]
    public function index(Ticket $ticket): JsonResponse
    {
        $this->denyAccessUnlessGranted(TicketVoter::VIEW, $ticket);
        $includeInternal = $this->isGranted(TicketVoter::INTERNAL_NOTE, $ticket);
        $messages = $this->messageRepository->findForTicket($ticket, $includeInternal);

        return $this->json(['data' => $messages], Response::HTTP_OK, [], ['groups' => ['message:read']]);
    }

    #[Route('', name: 'api_v1_messages_create', methods: ['POST'])]
    public function create(
        Ticket $ticket,
        #[MapRequestPayload] CreateMessageRequest $payload,
        #[CurrentUser] User $user,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(TicketVoter::REPLY, $ticket);

        $isInternal = $payload->isInternal;
        if ($isInternal && !$this->isGranted(TicketVoter::INTERNAL_NOTE, $ticket)) {
            throw $this->createAccessDeniedException('Apenas agentes e administradores podem criar notas internas.');
        }

        $message = $this->ticketService->addMessage($ticket, $user, $payload->body, [], $isInternal);

        return $this->json(['data' => $message], Response::HTTP_CREATED, [], ['groups' => ['message:read']]);
    }
}
