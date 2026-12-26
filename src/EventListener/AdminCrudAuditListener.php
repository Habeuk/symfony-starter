<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\AuditLog;
use App\Entity\SettingsApp;
use App\Entity\User;
use App\Enum\AuditAction;
use App\Service\Audit\AuditLogger;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Journal d'activité des écrans génériques (CRUD), là où aucun service métier n'existe :
 * - modification ou suppression d'un **autre** compte par un administrateur (noms des
 *   champs modifiés, jamais leurs valeurs) ;
 * - création et modification des réglages de l'instance (ancienne et nouvelle valeur).
 *
 * Pour tracer d'autres entités (réglages, formules…), ajouter une branche dans onFlush()
 * et utiliser changes() pour l'ancienne et la nouvelle valeur.
 *
 * Les lignes sont ajoutées au flush en cours : même transaction que la modification.
 */
#[AsDoctrineListener(Events::onFlush)]
final class AdminCrudAuditListener {

  /** Champs du compte dont la modification par un administrateur est tracée. */
  public const USER_WATCHED_FIELDS = ['email', 'password', 'firstName', 'lastName', 'phone', 'logo', 'roles', 'isVerified', 'status'];

  /** Champs techniques ignorés par changes(). */
  private const IGNORED_FIELDS = ['createdAt', 'updatedAt'];

  public function __construct(
    private readonly Security $security,
    private readonly RequestStack $requestStack
  ) {}

  public function onFlush(OnFlushEventArgs $args): void {
    $entityManager = $args->getObjectManager();
    $unitOfWork = $entityManager->getUnitOfWork();
    $actor = $this->security->getUser();
    $actor = $actor instanceof User ? $actor : null;
    $logs = [];

    foreach ($unitOfWork->getScheduledEntityUpdates() as $entity) {
      if ($entity instanceof User && self::isAdminActingOnOther($actor, $entity)) {
        $fields = self::watchedUserFields(array_keys($unitOfWork->getEntityChangeSet($entity)));
        if ($fields !== []) {
          $logs[] = [AuditAction::USER_UPDATED_BY_ADMIN, $entity, ['fields' => $fields]];
        }
      }
      elseif ($entity instanceof SettingsApp) {
        $changes = self::changes($unitOfWork->getEntityChangeSet($entity));
        if ($changes !== []) {
          $logs[] = [AuditAction::SETTINGS_UPDATED, $entity, ['changes' => $changes]];
        }
      }
    }
    foreach ($unitOfWork->getScheduledEntityInsertions() as $entity) {
      if ($entity instanceof SettingsApp) {
        $logs[] = [AuditAction::SETTINGS_UPDATED, $entity, ['created' => true, 'currency' => $entity->getCurrency()]];
      }
    }
    foreach ($unitOfWork->getScheduledEntityDeletions() as $entity) {
      if ($entity instanceof User && self::isAdminActingOnOther($actor, $entity)) {
        $logs[] = [AuditAction::USER_DELETED_BY_ADMIN, $entity, []];
      }
    }

    foreach ($logs as [$action, $subject, $context]) {
      $this->persist($entityManager, $action, $actor, $subject, $context);
    }
  }

  public static function isAdminActingOnOther(?User $actor, User $account): bool {
    return $actor !== null && $actor->isAdmin() && $actor !== $account
      && ($actor->getId() === null || $actor->getId() !== $account->getId());
  }

  /**
   * @param list<string|int> $changed
   * @return list<string>
   */
  public static function watchedUserFields(array $changed): array {
    return array_values(array_filter(self::USER_WATCHED_FIELDS, static fn (string $f): bool => in_array($f, $changed, true)));
  }

  /**
   * Ancienne et nouvelle valeur de chaque champ modifié (secrets retirés).
   *
   * @param array<string, array{0: mixed, 1: mixed}|mixed> $changeSet
   * @return array<string, mixed>
   */
  public static function changes(array $changeSet): array {
    $changes = [];
    foreach ($changeSet as $field => $values) {
      if (in_array($field, self::IGNORED_FIELDS, true) || !is_array($values)) {
        continue;
      }
      $changes[$field] = ['from' => $values[0] ?? null, 'to' => $values[1] ?? null];
    }
    return AuditLogger::clean($changes);
  }

  /**
   * @param array<string, mixed> $context
   */
  private function persist(EntityManagerInterface $entityManager, AuditAction $action, ?User $actor, object $subject, array $context): void {
    // AuditLogger::record() ne peut pas servir ici : en onFlush, il faut calculer le changeset à la main.
    $log = new AuditLog(
      $action,
      $actor,
      AuditLogger::subjectType($subject),
      AuditLogger::subjectId($subject),
      AuditLogger::subjectUuid($subject),
      AuditLogger::subjectLabel($subject),
      AuditLogger::clean($context),
      $this->requestStack->getCurrentRequest()?->getClientIp()
    );
    $entityManager->persist($log);
    $entityManager->getUnitOfWork()->computeChangeSet($entityManager->getClassMetadata(AuditLog::class), $log);
  }
}
