<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ChangePasswordType;
use App\Form\ProfileType;
use App\Service\AuditLogger;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/profile')]
class ProfileController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FileUploader $fileUploader,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    #[Route('', name: 'app_profile', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        #[CurrentUser] User $user,
    ): Response {
        $profileForm = $this->createForm(ProfileType::class, $user);
        $profileForm->handleRequest($request);

        if ($profileForm->isSubmitted() && $profileForm->isValid()) {
            /** @var UploadedFile|null $photo */
            $photo = $profileForm->get('photoFile')->getData();
            if ($photo !== null) {
                try {
                    $newName = $this->fileUploader->uploadAvatar($photo);
                    $oldName = $user->getPhoto();
                    $user->setPhoto($newName);
                    $this->fileUploader->removeAvatar($oldName);
                } catch (\InvalidArgumentException $e) {
                    $this->addFlash('danger', $e->getMessage());

                    return $this->redirectToRoute('app_profile');
                }
            }

            $this->auditLogger->log('user.updated', 'user', $user->getId(), ['self' => true], $user);
            $this->em->flush();
            $this->addFlash('success', 'Perfil atualizado com sucesso!');

            return $this->redirectToRoute('app_profile');
        }

        $passwordForm = $this->createForm(ChangePasswordType::class);
        $passwordForm->handleRequest($request);

        if ($passwordForm->isSubmitted() && $passwordForm->isValid()) {
            $newPlain = (string) $passwordForm->get('newPassword')->getData();
            $user->setPassword($passwordHasher->hashPassword($user, $newPlain));
            $this->auditLogger->log('user.password_changed', 'user', $user->getId(), ['via' => 'profile'], $user);
            $this->em->flush();
            $this->addFlash('success', 'Senha alterada com sucesso!');

            return $this->redirectToRoute('app_profile');
        }

        $newApiToken = $request->getSession()->remove('new_api_token');

        return $this->render('profile/index.html.twig', [
            'profileForm' => $profileForm,
            'passwordForm' => $passwordForm,
            'newApiToken' => is_string($newApiToken) ? $newApiToken : null,
        ]);
    }

    #[Route('/photo/{id}', name: 'app_profile_photo', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function photo(User $targetUser): Response
    {
        $photo = $targetUser->getPhoto();
        if ($photo === null || $photo === '') {
            throw $this->createNotFoundException('Usuário sem foto de perfil.');
        }

        $path = $this->fileUploader->getAvatarPath($photo);
        if (!is_file($path)) {
            throw $this->createNotFoundException('Arquivo de foto não encontrado.');
        }

        $response = new BinaryFileResponse($path);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->setPrivate();

        return $response;
    }

    #[Route('/api-token/generate', name: 'app_profile_token_generate', methods: ['POST'])]
    public function generateToken(Request $request, #[CurrentUser] User $user): Response
    {
        if (!$this->isCsrfTokenValid('profile_token_generate', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $plainToken = 'hd_' . bin2hex(random_bytes(24));
        $user->setApiTokenHash(hash('sha256', $plainToken));
        $this->auditLogger->log('user.api_token_generated', 'user', $user->getId(), [], $user);
        $this->em->flush();

        $request->getSession()->set('new_api_token', $plainToken);
        $this->addFlash('success', 'Novo token de API gerado! Copie-o agora — ele não será exibido novamente.');

        return $this->redirectToRoute('app_profile');
    }

    #[Route('/api-token/revoke', name: 'app_profile_token_revoke', methods: ['POST'])]
    public function revokeToken(Request $request, #[CurrentUser] User $user): Response
    {
        if (!$this->isCsrfTokenValid('profile_token_revoke', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $user->setApiTokenHash(null);
        $this->auditLogger->log('user.api_token_revoked', 'user', $user->getId(), [], $user);
        $this->em->flush();

        $this->addFlash('success', 'Token de API revogado.');

        return $this->redirectToRoute('app_profile');
    }
}
