<?php
declare(strict_types = 1);
namespace App\Service\User;

use App\Entity\User;
use App\Security\UserChecker;
use Habeuk\HbkSymfony\Service\SendMails;
use Psr\Log\LoggerInterface;

/**
 * E-mails au titulaire d'un compte suspendu puis réactivé.
 *
 * Un échec d'envoi n'annule pas la décision : il est seulement journalisé.
 */
class AccountSuspensionMailer {

  public function __construct(private readonly SendMails $sendMails, private readonly LoggerInterface $logger) {}

  public function suspended(User $account): void {
    $this->send($account, 'emails/account/suspended.html.twig', 'Votre compte est suspendu', [
      'message' => UserChecker::suspensionMessage($account),
      'until' => $account->getSuspendedUntil(),
      'reason' => $account->getSuspensionReason()
    ]);
  }

  public function reactivated(User $account): void {
    $this->send($account, 'emails/account/reactivated.html.twig', 'Votre compte est réactivé', []);
  }

  /**
   * @param array<string, mixed> $context
   */
  private function send(User $account, string $template, string $subject, array $context): void {
    $email = $account->getEmail();
    if ($email === '') {
      return;
    }
    $name = trim($account->getTitle());
    $this->sendMails->setTemplate($template);
    $this->sendMails->setContexts($context + [
      'userName' => $name !== '' ? $name : null
    ]);
    if (! $this->sendMails->sendCustom($email, $name !== '' ? $name : $email, $subject, null)) {
      $this->logger->warning('Account suspension e-mail not sent', [
        'account_id' => $account->getId(),
        'template' => $template
      ]);
    }
  }
}
