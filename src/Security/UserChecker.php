<?php
declare(strict_types = 1);
namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Contrôle du compte à la connexion ET à chaque requête authentifiée par JWT
 * (le passeport JWT n'est pas « pré-authentifié ») : une suspension coupe
 * donc aussi les sessions déjà ouvertes.
 */
final class UserChecker implements UserCheckerInterface {

  public const NOT_ACTIVATED_MESSAGE = 'Votre compte n’est pas encore validé. Veuillez consulter vos emails.';

  public function checkPreAuth(UserInterface $user): void {
    if (! $user instanceof User) {
      return;
    }
    if (! $user->isVerified()) {
      throw new CustomUserMessageAccountStatusException(self::NOT_ACTIVATED_MESSAGE);
    }
    if ($user->isSuspended()) {
      throw new CustomUserMessageAccountStatusException(self::suspensionMessage($user));
    }
  }

  public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void {}

  /**
   * Message montré au titulaire : date de fin éventuelle et motif.
   */
  public static function suspensionMessage(User $user): string {
    $until = $user->getSuspendedUntil();
    $message = $until === null ? 'Votre compte est suspendu.' : sprintf('Votre compte est suspendu jusqu’au %s.', $until->format('d/m/Y à H:i'));
    $reason = $user->getSuspensionReason();
    if ($reason !== null && $reason !== '') {
      $message .= ' Motif : ' . $reason;
    }
    return $message;
  }
}
