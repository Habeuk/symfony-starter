<?php

declare(strict_types=1);

namespace App\Tests\Support;

/**
 * Pose un identifiant sur une entité non persistée (tests sans base de données).
 */
trait EntityIdTrait {

  /**
   * @template T of object
   * @param T $entity
   * @return T
   */
  protected static function withId(object $entity, int $id): object {
    $reflection = new \ReflectionObject($entity);
    while (!$reflection->hasProperty('id')) {
      $reflection = $reflection->getParentClass();
      if ($reflection === false) {
        throw new \LogicException(sprintf('Aucune propriété "id" sur %s.', $entity::class));
      }
    }
    $reflection->getProperty('id')->setValue($entity, $id);
    return $entity;
  }
}
