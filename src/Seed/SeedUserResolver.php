<?php

declare(strict_types=1);

namespace App\Seed;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Component\Uid\Uuid;

/**
 * Retrouve l'utilisateur auquel rattacher un contenu seedé, à partir de son
 * UUID (comptes de data/seed/users.yaml créés par app:seed:users).
 *
 * Les utilisateurs déjà trouvés sont gardés en mémoire pour la durée de l'import.
 */
final class SeedUserResolver {

  /** @var array<string, User> */
  private array $cache = [];

  public function __construct(
    private readonly UserRepository $userRepository,
  ) {}

  /**
   * Retourne l'utilisateur, ou un message d'erreur prêt à afficher.
   *
   * @return User|string
   */
  public function resolve(mixed $value, string $field = 'owner'): User|string {
    $value = is_string($value) ? trim($value) : '';
    if (!Uuid::isValid($value)) {
      return sprintf('"%s" doit être l\'uuid d\'un utilisateur.', $field);
    }
    $key = Uuid::fromString($value)->toRfc4122();
    if (isset($this->cache[$key])) {
      return $this->cache[$key];
    }
    $user = $this->userRepository->findOneBy(['uuid' => Uuid::fromString($key)]);
    if (!$user instanceof User) {
      return sprintf('"%s" — aucun utilisateur d\'uuid %s (lancer app:seed:users au préalable ?).', $field, $key);
    }
    return $this->cache[$key] = $user;
  }

}
