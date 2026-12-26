<?php

declare(strict_types=1);

namespace App\Repository;

use App\Service\Search\SearchText;
use App\Entity\AuditLog;
use App\Enum\AuditAction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Lecture du journal d'activité (administrateurs). Aucune écriture hors AuditLogger.
 *
 * @extends ServiceEntityRepository<AuditLog>
 */
class AuditLogRepository extends ServiceEntityRepository {

  public function __construct(ManagerRegistry $registry) {
    parent::__construct($registry, AuditLog::class);
  }

  /**
   * @param array{actions?: list<AuditAction>, actorId?: int|null, subjectType?: string|null, subjectId?: int|null, from?: \DateTimeImmutable|null, to?: \DateTimeImmutable|null, search?: string|null, nothing?: bool} $filters
   * @return array{items: list<AuditLog>, total: int}
   */
  public function findPage(array $filters, int $page, int $limit): array {
    $qb = $this->createFilteredQueryBuilder($filters);
    $total = (int) (clone $qb)->select('COUNT(a.id)')->resetDQLPart('orderBy')->getQuery()->getSingleScalarResult();
    /** @var list<AuditLog> $items */
    $items = $qb->setFirstResult((max(1, $page) - 1) * $limit)
      ->setMaxResults($limit)
      ->getQuery()
      ->getResult();
    return ['items' => $items, 'total' => $total];
  }

  /**
   * @param array{actions?: list<AuditAction>, actorId?: int|null, subjectType?: string|null, subjectId?: int|null, from?: \DateTimeImmutable|null, to?: \DateTimeImmutable|null, search?: string|null, nothing?: bool} $filters
   */
  public function createFilteredQueryBuilder(array $filters): QueryBuilder {
    $qb = $this->createQueryBuilder('a')
      ->orderBy('a.occurredAt', 'DESC')
      ->addOrderBy('a.id', 'DESC');
    if ($filters['nothing'] ?? false) {
      return $qb->andWhere('1 = 0');
    }
    if (($filters['actions'] ?? []) !== []) {
      $qb->andWhere('a.action IN (:audit_actions)')->setParameter('audit_actions', $filters['actions']);
    }
    if (($filters['actorId'] ?? null) !== null) {
      $qb->andWhere('IDENTITY(a.actor) = :audit_actor')->setParameter('audit_actor', $filters['actorId']);
    }
    if (($filters['subjectType'] ?? null) !== null) {
      $qb->andWhere('a.subjectType = :audit_subject_type')->setParameter('audit_subject_type', $filters['subjectType']);
    }
    if (($filters['subjectId'] ?? null) !== null) {
      $qb->andWhere('a.subjectId = :audit_subject_id')->setParameter('audit_subject_id', $filters['subjectId']);
    }
    if (($filters['from'] ?? null) !== null) {
      $qb->andWhere('a.occurredAt >= :audit_from')->setParameter('audit_from', $filters['from']);
    }
    if (($filters['to'] ?? null) !== null) {
      $qb->andWhere('a.occurredAt < :audit_to')->setParameter('audit_to', $filters['to']);
    }
    // Insensible à la casse et aux accents (« Helene » trouve « Hélène »).
    $search = SearchText::normalize($filters['search'] ?? '');
    if ($search !== '') {
      $qb->andWhere('UNACCENT_LOWER(a.actorLabel) LIKE :audit_search OR UNACCENT_LOWER(a.subjectLabel) LIKE :audit_search')
        ->setParameter('audit_search', SearchText::containsPattern($search));
    }
    return $qb;
  }

  /**
   * Efface les adresses IP plus anciennes que $before. Mise à jour en DQL :
   * ne passe pas par les callbacks de l'entité (qui interdisent toute modification).
   */
  public function anonymizeIpBefore(\DateTimeImmutable $before): int {
    return (int) $this->createQueryBuilder('a')
      ->update()
      ->set('a.ipAddress', 'NULL')
      ->where('a.ipAddress IS NOT NULL')
      ->andWhere('a.occurredAt < :audit_before')
      ->setParameter('audit_before', $before)
      ->getQuery()
      ->execute();
  }
}
