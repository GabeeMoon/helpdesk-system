<?php

namespace App\Repository;

use App\Entity\AuditLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AuditLog>
 */
class AuditLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AuditLog::class);
    }

    /**
     * @return list<AuditLog>
     */
    public function findForEntity(string $entityType, int $entityId, int $limit = 50): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.actor', 'u')->addSelect('u')
            ->where('a.entityType = :type')
            ->andWhere('a.entityId = :id')
            ->setParameter('type', $entityType)
            ->setParameter('id', $entityId)
            ->orderBy('a.createdAt', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array{items: list<AuditLog>, total: int, pages: int, page: int}
     */
    public function search(?string $action, ?string $entityType, int $page = 1, int $perPage = 25): array
    {
        $page = max(1, $page);
        $qb = $this->createQueryBuilder('a')
            ->leftJoin('a.actor', 'u')->addSelect('u')
            ->orderBy('a.createdAt', 'DESC')
            ->addOrderBy('a.id', 'DESC');

        if ($action !== null && $action !== '') {
            $qb->andWhere('a.action = :action')->setParameter('action', $action);
        }

        if ($entityType !== null && $entityType !== '') {
            $qb->andWhere('a.entityType = :entityType')->setParameter('entityType', $entityType);
        }

        $qb->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);

        $paginator = new Paginator($qb->getQuery(), true);
        $total = count($paginator);
        $pages = max(1, (int) ceil($total / $perPage));

        /** @var list<AuditLog> $items */
        $items = iterator_to_array($paginator->getIterator());

        return [
            'items' => $items,
            'total' => $total,
            'pages' => $pages,
            'page' => min($page, $pages),
        ];
    }

    /**
     * @return list<string>
     */
    public function findDistinctActions(): array
    {
        $rows = $this->createQueryBuilder('a')
            ->select('DISTINCT a.action')
            ->orderBy('a.action', 'ASC')
            ->getQuery()
            ->getScalarResult();

        return array_values(array_map(static fn (array $row): string => (string) $row['action'], $rows));
    }
}
