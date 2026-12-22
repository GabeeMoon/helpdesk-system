<?php

namespace App\Repository;

use App\Entity\Message;
use App\Entity\Ticket;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Message>
 */
class MessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Message::class);
    }

    /**
     * Fetch messages with eager-loaded author and attachments without duplicating rows.
     *
     * @return list<Message>
     */
    public function findForTicket(Ticket $ticket, bool $includeInternal): array
    {
        $qb = $this->createQueryBuilder('m')
            ->leftJoin('m.author', 'a')->addSelect('a')
            ->leftJoin('m.attachments', 'att')->addSelect('att')
            ->where('m.ticket = :ticket')
            ->setParameter('ticket', $ticket)
            ->orderBy('m.createdAt', 'ASC')
            ->addOrderBy('m.id', 'ASC');

        if (!$includeInternal) {
            $qb->andWhere('m.isInternal = false');
        }

        return $qb->getQuery()->getResult();
    }
}
