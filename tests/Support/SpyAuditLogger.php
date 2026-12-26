<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\AuditLog;
use App\Entity\User;
use App\Enum\AuditAction;
use App\Service\Audit\AuditLogger;

/**
 * Garde en mémoire les lignes du journal d'activité au lieu de les persister.
 */
final class SpyAuditLogger extends AuditLogger {
  /** @var list<AuditLog> */
  public array $logs = [];

  /** @phpstan-ignore constructor.missingParentCall */
  public function __construct() {}

  public function record(AuditAction $action, ?User $actor, object $subject, array $context = []): AuditLog {
    $log = new AuditLog(
      $action,
      $actor,
      self::subjectType($subject),
      method_exists($subject, 'getId') && is_int($subject->getId()) ? $subject->getId() : null,
      null,
      self::subjectLabel($subject),
      self::clean($context)
    );
    $this->logs[] = $log;
    return $log;
  }

  public function recordNow(AuditAction $action, ?User $actor, object $subject, array $context = []): AuditLog {
    return $this->record($action, $actor, $subject, $context);
  }

  /**
   * @return list<string>
   */
  public function actions(): array {
    return array_map(static fn (AuditLog $l): string => $l->getAction()->value, $this->logs);
  }
}
