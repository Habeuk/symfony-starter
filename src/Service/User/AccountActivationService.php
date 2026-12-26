<?php
declare(strict_types = 1);
namespace App\Service\User;

use App\Entity\User;
use App\Repository\UserRepository;
use Habeuk\HbkSymfony\Security\EmailVerifier;

/**
 * Envoi du lien d'activation d'un compte.
 *
 * Le compte créé par POST /api/user/register reste inactif (isVerified = false)
 * jusqu'au clic sur le lien signé, traité par GET /api/verify/email.
 */
class AccountActivationService {

  /** Route qui valide le lien signé (RegistrationController::verifyUserEmail). */
  public const VERIFY_ROUTE = 'api_verify_email';

  public function __construct(private readonly UserRepository $userRepository, private readonly EmailVerifier $emailVerifier) {}

  public function sendActivationLink(User $user): void {
    $this->emailVerifier->sendEmailConfirmation(self::VERIFY_ROUTE, $user);
  }

  /**
   * Renvoie un nouveau lien si un compte non activé existe pour cette adresse.
   *
   * Le résultat ne doit jamais être exposé tel quel : la réponse HTTP reste
   * identique, que l'adresse ait un compte ou non.
   *
   * @return bool true si un lien a été envoyé
   */
  public function resend(string $email): bool {
    $email = trim($email);
    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
      return false;
    }
    $user = $this->userRepository->findOneBy([
      'email' => $email
    ]);
    if ($user === null || $user->isVerified()) {
      return false;
    }
    $this->sendActivationLink($user);
    return true;
  }
}
