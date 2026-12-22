<?php

namespace App\Repository;

use App\Dto\TicketFilter;
use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\TicketStatus;
use App\Enum\UserRole;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Ticket>
 */
class TicketRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ticket::class);
    }

    /**
     * Apply visibility rules based on user role so unauthorized tickets never leak.
     */
    public function applyVisibilityScope(QueryBuilder $qb, User $user): QueryBuilder
    {
        $role = $user->getRole();
        if ($role === UserRole::ROOT || $role === UserRole::ADMIN) {
            return $qb;
        }

        if ($role === UserRole::AGENT) {
            if ($user->getDepartment() !== null) {
                $qb->leftJoin('t.category', 'scopeCat')
                    ->leftJoin('t.coparticipants', 'scopeCop')
                    ->andWhere(
                        't.creator = :scopeUser OR t.assignee = :scopeUser OR scopeCop = :scopeUser OR scopeCat.department = :scopeDept OR t.assignee IS NULL'
                    )
                    ->setParameter('scopeUser', $user)
                    ->setParameter('scopeDept', $user->getDepartment());
            } else {
                $qb->leftJoin('t.coparticipants', 'scopeCop')
                    ->andWhere('t.creator = :scopeUser OR t.assignee = :scopeUser OR scopeCop = :scopeUser OR t.assignee IS NULL')
                    ->setParameter('scopeUser', $user);
            }

            return $qb;
        }

        $qb->leftJoin('t.coparticipants', 'scopeCop')
            ->andWhere('t.creator = :scopeUser OR t.assignee = :scopeUser OR scopeCop = :scopeUser')
            ->setParameter('scopeUser', $user);

        return $qb;
    }

    /**
     * @return array{items: list<Ticket>, total: int, pages: int, page: int, perPage: int}
     */
    public function search(TicketFilter $filter, User $user, int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $qb = $this->createQueryBuilder('t')
            ->select('DISTINCT t')
            ->leftJoin('t.creator', 'creator')
            ->leftJoin('t.assignee', 'assignee')
            ->leftJoin('t.category', 'category');

        $this->applyVisibilityScope($qb, $user);

        if ($filter->q !== null) {
            $needle = mb_strtolower($filter->q);
            $orX = $qb->expr()->orX(
                'LOWER(t.subject) LIKE :q',
                'LOWER(t.description) LIKE :q'
            );
            if (ctype_digit(ltrim($filter->q, '#'))) {
                $idVal = (int) ltrim($filter->q, '#');
                $orX->add('t.id = :qId');
                $qb->setParameter('qId', $idVal);
            }
            $qb->andWhere($orX)->setParameter('q', '%' . $needle . '%');
        }

        if ($filter->status !== null) {
            $qb->andWhere('t.status = :status')->setParameter('status', $filter->status);
        }

        if ($filter->priority !== null) {
            $qb->andWhere('t.priority = :priority')->setParameter('priority', $filter->priority);
        }

        if ($filter->categoryId !== null) {
            $qb->andWhere('category.id = :categoryId')->setParameter('categoryId', $filter->categoryId);
        }

        if ($filter->assigneeId !== null) {
            $qb->andWhere('assignee.id = :assigneeId')->setParameter('assigneeId', $filter->assigneeId);
        }

        if ($filter->overdueOnly) {
            $qb->andWhere('t.status != :resolvedStatus')
                ->andWhere('t.dueAt < :now')
                ->setParameter('resolvedStatus', TicketStatus::RESOLVED)
                ->setParameter('now', new \DateTimeImmutable());
        }

        if ($filter->scope === 'created') {
            $qb->andWhere('t.creator = :currentUser')->setParameter('currentUser', $user);
        } elseif ($filter->scope === 'assigned') {
            $qb->andWhere('t.assignee = :currentUser')->setParameter('currentUser', $user);
        } elseif ($filter->scope === 'mine') {
            $qb->leftJoin('t.coparticipants', 'mineCop')
                ->andWhere('t.creator = :currentUser OR t.assignee = :currentUser OR mineCop = :currentUser')
                ->setParameter('currentUser', $user);
        }

        match ($filter->sort) {
            'created_desc' => $qb->orderBy('t.createdAt', 'DESC'),
            'created_asc' => $qb->orderBy('t.createdAt', 'ASC'),
            'due_asc' => $qb->orderBy('t.dueAt', 'ASC'),
            'priority_desc' => $qb->orderBy('t.dueAt', 'ASC')->addOrderBy('t.createdAt', 'DESC'),
            default => $qb->orderBy('t.updatedAt', 'DESC'),
        };
        $qb->addOrderBy('t.id', 'DESC');

        $qb->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);

        $paginator = new Paginator($qb->getQuery(), true);
        $total = count($paginator);
        $pages = max(1, (int) ceil($total / $perPage));

        /** @var list<Ticket> $items */
        $items = iterator_to_array($paginator->getIterator());

        return [
            'items' => $items,
            'total' => $total,
            'pages' => $pages,
            'page' => min($page, $pages),
            'perPage' => $perPage,
        ];
    }

    /**
     * @return list<Ticket>
     */
    public function findAllVisibleForMetrics(User $user): array
    {
        $qb = $this->createQueryBuilder('t')
            ->select('DISTINCT t')
            ->leftJoin('t.category', 'cat')->addSelect('cat')
            ->leftJoin('t.assignee', 'asg')->addSelect('asg')
            ->leftJoin('t.creator', 'crt')->addSelect('crt');

        $this->applyVisibilityScope($qb, $user);

        return $qb->getQuery()->getResult();
    }

    /**
     * @return list<Ticket>
     */
    public function findMyQueue(User $user, int $limit = 8): array
    {
        $qb = $this->createQueryBuilder('t')
            ->select('DISTINCT t')
            ->leftJoin('t.category', 'cat')->addSelect('cat')
            ->leftJoin('t.creator', 'crt')->addSelect('crt')
            ->leftJoin('t.assignee', 'asg')->addSelect('asg')
            ->where('t.status != :resolved')
            ->setParameter('resolved', TicketStatus::RESOLVED);

        if ($user->getRole()->isPrivileged()) {
            // Show urgent/overdue queue first for admins
        } else {
            $qb->leftJoin('t.coparticipants', 'cop')
                ->andWhere('t.assignee = :user OR t.creator = :user OR cop = :user')
                ->setParameter('user', $user);
        }

        return $qb->orderBy('t.dueAt', 'ASC')
            ->addOrderBy('t.updatedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find overdue tickets not yet notified via SLA alert.
     *
     * @return list<Ticket>
     */
    public function findOverdueUnnotified(?\DateTimeImmutable $now = null): array
    {
        return $this->createQueryBuilder('t')
            ->leftJoin('t.assignee', 'a')->addSelect('a')
            ->leftJoin('t.creator', 'c')->addSelect('c')
            ->where('t.status != :resolved')
            ->andWhere('t.dueAt < :now')
            ->andWhere('t.slaNotifiedAt IS NULL')
            ->setParameter('resolved', TicketStatus::RESOLVED)
            ->setParameter('now', $now ?? new \DateTimeImmutable())
            ->orderBy('t.dueAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
