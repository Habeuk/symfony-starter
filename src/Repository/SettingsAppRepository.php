<?php
declare(strict_types = 1);
namespace App\Repository;

use App\Entity\SettingsApp;
use Doctrine\Persistence\ManagerRegistry;
use Habeuk\HbkSymfony\Repository\BaseRepository;
use Habeuk\HbkSymfony\Security\QueryFilter\EntityVisibilityFilter;

/**
 * @extends BaseRepository<SettingsApp>
 */
class SettingsAppRepository extends BaseRepository {

  public function __construct(ManagerRegistry $registry, EntityVisibilityFilter $entityVisibilityFilter) {
    parent::__construct($registry, SettingsApp::class, $entityVisibilityFilter);
  }

  /**
   * Ligne de réglages en vigueur : la plus ancienne active.
   */
  public function findCurrent(): ?SettingsApp {
    return $this->findOneBy([
      'status' => true
    ], [
      'id' => 'ASC'
    ]);
  }
}
