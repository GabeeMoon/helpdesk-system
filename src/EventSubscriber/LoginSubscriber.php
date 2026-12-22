<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

class LoginSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
            LoginFailureEvent::class => 'onLoginFailure',
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        if ($event->getFirewallName() === 'api') {
            return;
        }

        $user = $event->getUser();
        if (!$user instanceof User) {
            return;
        }

        $user->setLastLoginAt(new \DateTimeImmutable());
        $this->auditLogger->log(
            'user.login',
            'user',
            $user->getId(),
            ['email' => $user->getEmail()],
            $user
        );
        $this->em->flush();
    }

    public function onLoginFailure(LoginFailureEvent $event): void
    {
        if ($event->getFirewallName() === 'api') {
            return;
        }

        $email = (string) $event->getRequest()->request->get('_username', '');
        $this->auditLogger->log(
            'user.login_failed',
            'user',
            null,
            [
                'email' => mb_strtolower(trim($email)),
                'reason' => $event->getException()->getMessageKey(),
            ],
            null,
            true
        );
    }
}
