<?php

namespace App\Service;

use App\Entity\AuditLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

class AuditLogger
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Security $security,
        private readonly RequestStack $requestStack,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        array $data = [],
        ?User $actor = null,
        bool $flush = false,
    ): AuditLog {
        $resolvedActor = $actor;
        if ($resolvedActor === null) {
            $user = $this->security->getUser();
            $resolvedActor = $user instanceof User ? $user : null;
        }

        $ip = $this->requestStack->getCurrentRequest()?->getClientIp();

        $entry = (new AuditLog())
            ->setActor($resolvedActor)
            ->setAction($action)
            ->setEntityType($entityType)
            ->setEntityId($entityId)
            ->setData($data)
            ->setIp($ip);

        $this->em->persist($entry);
        if ($flush) {
            $this->em->flush();
        }

        return $entry;
    }
}
