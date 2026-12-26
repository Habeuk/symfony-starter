<?php
declare(strict_types = 1);
namespace App\Security;

use App\Entity\RefreshToken;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Supprime les jetons de rafraîchissement d'un compte : il devra se
 * reconnecter (ce qui lui sera refusé s'il est suspendu).
 */
class RefreshTokenRevoker {

  public function __construct(private readonly EntityManagerInterface $entityManager) {}

  public function revokeFor(User $user): int {
    // Sans e-mail (identifiant des jetons), aucun jeton ne peut exister.
    if ($user->getEmail() === '') {
      return 0;
    }
    $deleted = $this->entityManager->createQueryBuilder()
      ->delete(RefreshToken::class, 'rt')
      ->where('rt.username = :rt_username')
      ->setParameter('rt_username', $user->getUserIdentifier())
      ->getQuery()
      ->execute();
    return is_int($deleted) ? $deleted : 0;
  }
}
