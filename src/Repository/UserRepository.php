<?php
namespace App\Repository;

use App\Entity\User;
use Habeuk\HbkSymfony\Security\QueryFilter\EntityVisibilityFilter;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use Habeuk\HbkSymfony\Repository\BaseRepository;
use App\Service\Search\SearchText;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 *
 * @extends BaseRepository<User>
 */
class UserRepository extends BaseRepository implements PasswordUpgraderInterface {

  public function __construct(ManagerRegistry $registry, EntityVisibilityFilter $entityVisibilityFilter) {
    parent::__construct($registry, User::class, $entityVisibilityFilter);
  }

  /**
   * Used to upgrade (rehash) the user's password automatically over time.
   */
  public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void {
    if (! $user instanceof User) {
      throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
    }
    $user->setHashedPassword($newHashedPassword);
    $this->getEntityManager()->persist($user);
    $this->getEntityManager()->flush();
  }

  /**
   * Page de la liste d'administration des comptes, du plus récent au plus ancien.
   *
   * @param string|null $search recherche dans l'e-mail, le prénom, le nom et le téléphone (sans tenir compte de la casse)
   * @param bool $suspendedOnly comptes ayant une suspension enregistrée (en cours ou datée)
   * @return array{items: list<User>, total: int}
   */
  public function findAdminPage(?string $search, bool $suspendedOnly, int $page, int $limit): array {
    $query = $this->createAdminPageQueryBuilder($search, $suspendedOnly)
      ->getQuery()
      ->setFirstResult((max(1, $page) - 1) * $limit)
      ->setMaxResults($limit);
    $paginator = new Paginator($query, false);
    /** @var list<User> $items */
    $items = array_values(iterator_to_array($paginator));
    return [
      'items' => $items,
      'total' => count($paginator)
    ];
  }

  public function createAdminPageQueryBuilder(?string $search, bool $suspendedOnly): QueryBuilder {
    $qb = $this->createQueryBuilder('acc')
      ->orderBy('acc.createdAt', 'DESC')
      ->addOrderBy('acc.id', 'DESC');
    // Insensible à la casse et aux accents (« helene » trouve « Hélène »).
    $search = SearchText::normalize($search ?? '');
    if ($search !== '') {
      $qb->andWhere('UNACCENT_LOWER(acc.email) LIKE :acc_search OR UNACCENT_LOWER(acc.firstName) LIKE :acc_search OR UNACCENT_LOWER(acc.lastName) LIKE :acc_search OR acc.phone LIKE :acc_search')
        ->setParameter('acc_search', SearchText::containsPattern($search));
    }
    if ($suspendedOnly) {
      $qb->andWhere('acc.suspendedAt IS NOT NULL');
    }
    return $qb;
  }
}
