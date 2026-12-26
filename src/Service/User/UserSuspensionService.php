<?php
declare(strict_types = 1);
namespace App\Service\User;

use App\Entity\User;
use App\Enum\AuditAction;
use App\Security\RefreshTokenRevoker;
use App\Service\Audit\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Suspension et réactivation d'un compte par un administrateur.
 *
 * Effets d'une suspension :
 * - connexion refusée et sessions coupées (App\Security\UserChecker) ;
 * - jetons de rafraîchissement supprimés ;
 * - inscription au journal d'activité ;
 * - titulaire prévenu par e-mail, avec le motif et la date de fin.
 *
 * Chaque projet branche ici ses effets métier (masquer les contenus publics
 * du compte, prévenir ses interlocuteurs…).
 */
class UserSuspensionService {

  public function __construct(private readonly EntityManagerInterface $entityManager, private readonly RefreshTokenRevoker $refreshTokenRevoker,
    private readonly AccountSuspensionMailer $mailer, private readonly AuditLogger $auditLogger, private readonly LoggerInterface $logger) {}

  /**
   * Suspend le compte, ou modifie une suspension en cours (motif, date de fin).
   *
   * @throws \InvalidArgumentException données invalides (motif, date)
   * @throws \DomainException action interdite (auteur, cible)
   */
  public function suspend(User $account, User $admin, string $reason, ?\DateTimeImmutable $until = null, ?\DateTimeImmutable $now = null): void {
    $now ??= new \DateTimeImmutable();
    $this->assertCanActOn($account, $admin);
    $reason = trim(strip_tags($reason));
    if ($reason === '') {
      throw new \InvalidArgumentException('Le motif de la suspension est obligatoire.');
    }
    if (mb_strlen($reason) > User::SUSPENSION_REASON_MAX_LENGTH) {
      throw new \InvalidArgumentException(sprintf('Le motif ne doit pas dépasser %d caractères.', User::SUSPENSION_REASON_MAX_LENGTH));
    }
    if ($until !== null && $until <= $now) {
      throw new \InvalidArgumentException('La date de fin de suspension doit être dans le futur.');
    }

    $wasSuspended = $account->isSuspended($now);
    $account->suspend($admin, $reason, $until, $now);
    $this->auditLogger->record($wasSuspended ? AuditAction::USER_SUSPENSION_UPDATED : AuditAction::USER_SUSPENDED, $admin, $account, [
      'reason' => $reason,
      'until' => $until
    ]);
    $this->entityManager->flush();
    $this->refreshTokenRevoker->revokeFor($account);

    $this->logger->info('Account suspended', [
      'account_id' => $account->getId(),
      'admin_id' => $admin->getId(),
      'until' => $until?->format(\DateTimeInterface::ATOM),
      'update' => $wasSuspended
    ]);
    $this->mailer->suspended($account);
  }

  /**
   * @throws \DomainException action interdite ou compte non suspendu
   */
  public function reactivate(User $account, User $admin): void {
    $this->assertCanActOn($account, $admin);
    if ($account->getSuspendedAt() === null) {
      throw new \DomainException('Ce compte n\'est pas suspendu.');
    }
    $previousReason = $account->getSuspensionReason();
    $account->reactivate();
    $this->auditLogger->record(AuditAction::USER_REACTIVATED, $admin, $account, [
      'previousReason' => $previousReason
    ]);
    $this->entityManager->flush();

    $this->logger->info('Account reactivated', [
      'account_id' => $account->getId(),
      'admin_id' => $admin->getId()
    ]);
    $this->mailer->reactivated($account);
  }

  private function assertCanActOn(User $account, User $admin): void {
    if (! $admin->isAdmin()) {
      throw new \DomainException('Action réservée aux administrateurs.');
    }
    if ($account === $admin || ($account->getId() !== null && $account->getId() === $admin->getId())) {
      throw new \DomainException('Vous ne pouvez pas suspendre ou réactiver votre propre compte.');
    }
    if ($account->isSuperAdmin()) {
      throw new \DomainException('Un compte super-administrateur ne peut pas être suspendu.');
    }
  }
}
