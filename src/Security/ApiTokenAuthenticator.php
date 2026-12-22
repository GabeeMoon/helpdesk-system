<?php

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

class ApiTokenAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {
    }

    public function supports(Request $request): ?bool
    {
        return $request->headers->has('Authorization')
            && str_starts_with((string) $request->headers->get('Authorization'), 'Bearer ');
    }

    public function authenticate(Request $request): Passport
    {
        $header = (string) $request->headers->get('Authorization', '');
        $plainToken = trim(substr($header, 7));

        if ($plainToken === '') {
            throw new CustomUserMessageAuthenticationException('Token de API ausente.');
        }

        $tokenHash = hash('sha256', $plainToken);
        $user = $this->userRepository->findOneBy(['apiTokenHash' => $tokenHash]);

        if (!$user instanceof User || $user->getApiTokenHash() === null || !hash_equals($user->getApiTokenHash(), $tokenHash)) {
            throw new CustomUserMessageAuthenticationException('Token de API inválido.');
        }

        if (!$user->isActive()) {
            throw new CustomUserMessageAuthenticationException('Usuário inativo.');
        }

        return new SelfValidatingPassport(
            new UserBadge($user->getUserIdentifier(), static fn (): User => $user)
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new JsonResponse([
            'error' => 'unauthorized',
            'message' => $exception->getMessageKey(),
        ], Response::HTTP_UNAUTHORIZED);
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return new JsonResponse([
            'error' => 'unauthorized',
            'message' => 'Autenticação via Bearer token obrigatória.',
        ], Response::HTTP_UNAUTHORIZED);
    }
}
