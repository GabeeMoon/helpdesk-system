<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\User;
use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/notifications')]
class NotificationController extends AbstractController
{
    public function __construct(
        private readonly NotificationRepository $notificationRepository,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('', name: 'app_notification_index', methods: ['GET'])]
    public function index(#[CurrentUser] User $user): Response
    {
        return $this->render('notification/index.html.twig', [
            'notifications' => $this->notificationRepository->findLatestForUser($user, 100),
            'unreadCount' => $this->notificationRepository->countUnreadForUser($user),
        ]);
    }

    #[Route('/poll', name: 'app_notification_poll', methods: ['GET'])]
    public function poll(#[CurrentUser] User $user): JsonResponse
    {
        $items = $this->notificationRepository->findLatestForUser($user, 8);
        $unreadCount = $this->notificationRepository->countUnreadForUser($user);

        return new JsonResponse([
            'unreadCount' => $unreadCount,
            'items' => array_map(static fn (Notification $n): array => [
                'id' => $n->getId(),
                'message' => $n->getMessage(),
                'link' => $n->getLink() ?? '/notifications',
                'isRead' => $n->isRead(),
                'createdAt' => $n->getCreatedAt()->format('d/m H:i'),
            ], $items),
        ]);
    }

    #[Route('/{id}/read', name: 'app_notification_read', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function markRead(Notification $notification, Request $request, #[CurrentUser] User $user): Response
    {
        if ($notification->getUser()->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid('notification_read_' . $notification->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $notification->setIsRead(true);
        $this->em->flush();

        if ($request->isXmlHttpRequest() || $request->headers->get('Accept') === 'application/json') {
            return new JsonResponse(['ok' => true]);
        }

        $link = $notification->getLink();
        if ($link !== null && str_starts_with($link, '/')) {
            return $this->redirect($link);
        }

        return $this->redirectToRoute('app_notification_index');
    }

    #[Route('/read-all', name: 'app_notification_read_all', methods: ['POST'])]
    public function markAllRead(Request $request, #[CurrentUser] User $user): Response
    {
        if (!$this->isCsrfTokenValid('notifications_read_all', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $this->notificationRepository->markAllReadForUser($user);

        if ($request->isXmlHttpRequest() || $request->headers->get('Accept') === 'application/json') {
            return new JsonResponse(['ok' => true]);
        }

        $this->addFlash('success', 'Todas as notificações foram marcadas como lidas.');

        return $this->redirectToRoute('app_notification_index');
    }
}
