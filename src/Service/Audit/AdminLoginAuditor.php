<?php

declare(strict_types=1);

namespace App\Service\Audit;

use App\Entity\User;
use App\Enum\AuditAction;
use App\Repository\UserRepository;
use Psr\Log\LoggerInterface;

/**
 * Connexions des comptes administrateurs au journal d'activité.
 *
 * Seuls les comptes administrateurs existants sont tracés (pas les essais sur
 * des adresses inconnues). Une erreur d'écriture ne bloque jamais la connexion :
 * elle est consignée dans les journaux applicatifs.
 */
class AdminLoginAuditor {

  public const METHOD_PASSWORD = 'password';
  public const METHOD_CODE = 'code';
  public const METHOD_LINK = 'link';

  public function __construct(
    private readonly AuditLogger $auditLogger,
    private readonly UserRepository $userRepository,
    private readonly LoggerInterface $logger
  ) {}

  public function success(User $user, string $method): void {
    if (!$user->isAdmin()) {
      return;
    }
    $this->write(AuditAction::ADMIN_LOGIN, $user, ['method' => $method]);
  }

  public function failure(?string $email, string $method, string $reason, ?User $user = null): void {
    $email = trim((string) $email);
    if ($user === null && $email !== '') {
      $found = $this->userRepository->findOneBy(['email' => mb_strtolower($email)]) ?? $this->userRepository->findOneBy(['email' => $email]);
      $user = $found instanceof User ? $found : null;
    }
    if ($user === null || !$user->isAdmin()) {
      return;
    }
    // Échec : l'auteur n'est pas authentifié, seul l'objet (le compte visé) est connu.
    $this->write(AuditAction::ADMIN_LOGIN_FAILED, null, ['method' => $method, 'reason' => $reason], $user);
  }

  /**
   * @param array<string, mixed> $context
   */
  private function write(AuditAction $action, ?User $actor, array $context, ?User $subject = null): void {
    try {
      $this->auditLogger->recordNow($action, $actor, $subject ?? $actor ?? throw new \LogicException('Sujet manquant.'), $context);
    }
    catch (\Throwable $e) {
      $this->logger->error('Audit log write failed for admin login', ['action' => $action->value, 'exception' => $e]);
    }
  }
}
