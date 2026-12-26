<?php

declare(strict_types=1);

namespace App\Service\Audit;

use App\Entity\AuditLog;
use App\Entity\User;
use App\Enum\AuditAction;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Uid\Uuid;

/**
 * Écrit le journal d'activité.
 *
 * `record()` ajoute la ligne à l'unité de travail sans flush : elle est enregistrée
 * dans la même transaction que l'action, par le flush de l'appelant.
 * `recordNow()` enregistre immédiatement (connexions, hors de toute action métier).
 */
class AuditLogger {

  /** Accesseurs essayés, dans l'ordre, pour nommer l'objet. */
  private const LABEL_GETTERS = ['getTitle', 'getName', 'getLabel'];

  public function __construct(
    private readonly EntityManagerInterface $entityManager,
    private readonly RequestStack $requestStack
  ) {}

  /**
   * @param array<string, mixed> $context
   */
  public function record(AuditAction $action, ?User $actor, object $subject, array $context = []): AuditLog {
    $log = new AuditLog(
      $action,
      $actor,
      self::subjectType($subject),
      self::subjectId($subject),
      self::subjectUuid($subject),
      self::subjectLabel($subject),
      self::clean($context),
      $this->requestStack->getCurrentRequest()?->getClientIp()
    );
    $this->entityManager->persist($log);
    return $log;
  }

  /**
   * @param array<string, mixed> $context
   */
  public function recordNow(AuditAction $action, ?User $actor, object $subject, array $context = []): AuditLog {
    $log = $this->record($action, $actor, $subject, $context);
    $this->entityManager->flush();
    return $log;
  }

  public static function subjectType(object $subject): string {
    $class = $subject::class;
    // Proxys Doctrine : nom de la classe réelle.
    if (str_contains($class, '__CG__')) {
      $parent = get_parent_class($subject);
      $class = $parent !== false ? $parent : $class;
    }
    $position = strrpos($class, '\\');
    return $position === false ? $class : substr($class, $position + 1);
  }

  public static function subjectLabel(object $subject): string {
    if ($subject instanceof AuditSubjectInterface) {
      return $subject->getAuditLabel();
    }
    if ($subject instanceof User) {
      return $subject->getEmail();
    }
    foreach (self::LABEL_GETTERS as $getter) {
      $callable = [$subject, $getter];
      $label = is_callable($callable) ? $callable() : null;
      if (is_string($label) && trim($label) !== '') {
        return $label;
      }
    }
    $id = self::subjectId($subject);
    return self::subjectType($subject) . ($id !== null ? ' n° ' . $id : '');
  }

  public static function subjectId(object $subject): ?int {
    return method_exists($subject, 'getId') && is_int($id = $subject->getId()) ? $id : null;
  }

  public static function subjectUuid(object $subject): ?Uuid {
    return method_exists($subject, 'getUuid') && ($uuid = $subject->getUuid()) instanceof Uuid ? $uuid : null;
  }

  /**
   * Retire les valeurs secrètes et normalise les dates et énumérations.
   *
   * @param array<string, mixed> $context
   * @return array<string, mixed>
   */
  public static function clean(array $context): array {
    $clean = [];
    foreach ($context as $key => $value) {
      if (preg_match('/password|token|secret/i', $key) === 1) {
        continue;
      }
      $clean[$key] = match (true) {
        $value instanceof \DateTimeInterface => $value->format(\DateTimeInterface::ATOM),
        $value instanceof \BackedEnum => $value->value,
        is_array($value) => self::clean($value),
        is_scalar($value), $value === null => $value,
        default => get_debug_type($value),
      };
    }
    return $clean;
  }
}
