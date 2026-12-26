<?php
declare(strict_types = 1);
namespace App\Security\QueryFilter\Entity;

use App\Entity\SettingsApp;
use Doctrine\ORM\QueryBuilder;
use Habeuk\HbkSymfony\Security\QueryFilter\Entity\AbstractQueryVisibilityFilter;
use Habeuk\HbkSymfony\Shared\Doctrine\BaseUser;

/**
 * Réglages de l'instance : donnée globale, sans propriétaire. L'accès est
 * réservé aux administrateurs par MenuFrontendConfig.
 */
final readonly class SettingsAppVisibilityFilter extends AbstractQueryVisibilityFilter {

  public function supports(string $entityClass): bool {
    return $entityClass === SettingsApp::class;
  }

  public function apply(QueryBuilder $qb, BaseUser $user, string $rootAlias, string $entityClass): void {}
}
