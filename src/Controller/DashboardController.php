<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\TicketRepository;
use App\Service\MetricsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_dashboard', methods: ['GET'])]
    public function index(
        TicketRepository $ticketRepository,
        MetricsService $metricsService,
        #[CurrentUser] User $user,
    ): Response {
        $visibleTickets = $ticketRepository->findAllVisibleForMetrics($user);
        $metrics = $metricsService->computeFromTickets($visibleTickets);
        $myQueue = $ticketRepository->findMyQueue($user, 8);

        return $this->render('dashboard/index.html.twig', [
            'metrics' => $metrics,
            'myQueue' => $myQueue,
        ]);
    }
}
