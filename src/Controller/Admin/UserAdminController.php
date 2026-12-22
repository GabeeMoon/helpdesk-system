<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Enum\UserRole;
use App\Form\UserAdminType;
use App\Repository\UserRepository;
use App\Security\Voter\UserVoter;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/admin/users')]
class UserAdminController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $em,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    #[Route('', name: 'app_admin_users_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $search = $request->query->get('q');

        return $this->render('admin/users/index.html.twig', [
            'users' => $this->userRepository->findAllWithDepartment(is_string($search) ? $search : null),
            'search' => is_string($search) ? $search : '',
        ]);
    }

    #[Route('/new', name: 'app_admin_users_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        #[CurrentUser] User $actor,
    ): Response {
        $user = new User();
        $actorIsRoot = $actor->getRole() === UserRole::ROOT;

        $form = $this->createForm(UserAdminType::class, $user, [
            'is_new' => true,
            'actor_is_root' => $actorIsRoot,
            'can_change_role' => true,
            'can_toggle_active' => true,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Double-check privilege escalation server-side
            if (!$actorIsRoot && $user->getRole()->isPrivileged()) {
                throw $this->createAccessDeniedException('Apenas usuários ROOT podem criar administradores ou ROOT.');
            }

            $plainPassword = (string) $form->get('plainPassword')->getData();
            $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            $this->em->persist($user);
            $this->em->flush();

            $this->auditLogger->log('user.created', 'user', $user->getId(), [
                'email' => $user->getEmail(),
                'role' => $user->getRole()->value,
            ], $actor, true);

            $this->addFlash('success', 'Usuário criado com sucesso!');

            return $this->redirectToRoute('app_admin_users_index');
        }

        return $this->render('admin/users/form.html.twig', [
            'form' => $form,
            'targetUser' => $user,
            'isNew' => true,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_users_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        User $targetUser,
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        #[CurrentUser] User $actor,
    ): Response {
        $this->denyAccessUnlessGranted(UserVoter::EDIT, $targetUser);

        $actorIsRoot = $actor->getRole() === UserRole::ROOT;
        $canChangeRole = $this->isGranted(UserVoter::ASSIGN_ROLE, $targetUser);
        $canToggleActive = $this->isGranted(UserVoter::TOGGLE_ACTIVE, $targetUser);
        $originalRole = $targetUser->getRole();
        $originalActive = $targetUser->isActive();

        $form = $this->createForm(UserAdminType::class, $targetUser, [
            'is_new' => false,
            'actor_is_root' => $actorIsRoot,
            'can_change_role' => $canChangeRole,
            'can_toggle_active' => $canToggleActive,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$canChangeRole) {
                $targetUser->setRole($originalRole);
            } elseif (!$actorIsRoot && $targetUser->getRole()->isPrivileged()) {
                throw $this->createAccessDeniedException('Apenas usuários ROOT podem promover para ADMIN ou ROOT.');
            }

            if (!$canToggleActive) {
                $targetUser->setIsActive($originalActive);
            }

            $plainPassword = (string) ($form->get('plainPassword')->getData() ?? '');
            if ($plainPassword !== '') {
                $targetUser->setPassword($passwordHasher->hashPassword($targetUser, $plainPassword));
            }

            $this->auditLogger->log('user.updated', 'user', $targetUser->getId(), [
                'email' => $targetUser->getEmail(),
                'role' => $targetUser->getRole()->value,
                'isActive' => $targetUser->isActive(),
            ], $actor);
            $this->em->flush();

            $this->addFlash('success', 'Usuário atualizado com sucesso!');

            return $this->redirectToRoute('app_admin_users_index');
        }

        return $this->render('admin/users/form.html.twig', [
            'form' => $form,
            'targetUser' => $targetUser,
            'isNew' => false,
        ]);
    }

    #[Route('/{id}/toggle-active', name: 'app_admin_users_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggleActive(User $targetUser, Request $request, #[CurrentUser] User $actor): Response
    {
        $this->denyAccessUnlessGranted(UserVoter::TOGGLE_ACTIVE, $targetUser);

        if (!$this->isCsrfTokenValid('user_toggle_' . $targetUser->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $targetUser->setIsActive(!$targetUser->isActive());
        $this->auditLogger->log('user.updated', 'user', $targetUser->getId(), [
            'email' => $targetUser->getEmail(),
            'isActive' => $targetUser->isActive(),
        ], $actor);
        $this->em->flush();

        $this->addFlash('success', $targetUser->isActive() ? 'Usuário reativado.' : 'Usuário desativado.');

        return $this->redirectToRoute('app_admin_users_index');
    }
}
