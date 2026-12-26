<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\AuditAction;
use App\Repository\AuditLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Habeuk\HbkSymfony\Shared\Doctrine\Traits\UuidTrait;
use Symfony\Component\Uid\Uuid;

/**
 * Ligne du journal d'activité : qui, quoi, quand, sur quel objet.
 *
 * Immuable : construite en une fois, jamais modifiée ni supprimée (PreUpdate et
 * PreRemove refusent). Pas de MenuFrontendConfig : absente du CRUD générique.
 * L'objet est désigné par type et identifiant, sans clé étrangère, et ses
 * libellés sont figés pour survivre à sa suppression.
 */
#[ORM\Entity(repositoryClass: AuditLogRepository::class)]
#[ORM\Table(name: 'audit_log')]
#[ORM\Index(name: 'IDX_AUDIT_LOG_OCCURRED_AT', columns: ['occurred_at'])]
#[ORM\Index(name: 'IDX_AUDIT_LOG_SUBJECT', columns: ['subject_type', 'subject_id'])]
#[ORM\Index(name: 'IDX_AUDIT_LOG_ACTOR', columns: ['actor_id', 'occurred_at'])]
#[ORM\Index(name: 'IDX_AUDIT_LOG_ACTION', columns: ['action'])]
#[ORM\HasLifecycleCallbacks]
class AuditLog {
  use UuidTrait;

  // Pas d'AbstractBaseEntity : son contrat impose createdAt/updatedAt, sans objet pour une ligne immuable.
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  private ?int $id = null;

  public const SYSTEM_LABEL = 'Système';

  #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
  private \DateTimeImmutable $occurredAt;

  #[ORM\Column(length: 60, enumType: AuditAction::class)]
  private AuditAction $action;

  #[ORM\ManyToOne(targetEntity: User::class)]
  #[ORM\JoinColumn(name: 'actor_id', nullable: true, onDelete: 'SET NULL')]
  private ?User $actor;

  #[ORM\Column(length: 180)]
  private string $actorLabel;

  #[ORM\Column(length: 60)]
  private string $subjectType;

  #[ORM\Column(nullable: true)]
  private ?int $subjectId;

  #[ORM\Column(type: 'uuid', nullable: true)]
  private ?Uuid $subjectUuid;

  #[ORM\Column(length: 255)]
  private string $subjectLabel;

  /** @var array<string, mixed> */
  #[ORM\Column(type: Types::JSON)]
  private array $context;

  #[ORM\Column(length: 45, nullable: true)]
  private ?string $ipAddress;

  /**
   * @param array<string, mixed> $context
   */
  public function __construct(
    AuditAction $action,
    ?User $actor,
    string $subjectType,
    ?int $subjectId,
    ?Uuid $subjectUuid,
    string $subjectLabel,
    array $context = [],
    ?string $ipAddress = null,
    ?\DateTimeImmutable $occurredAt = null
  ) {
    $this->action = $action;
    $this->actor = $actor;
    $this->actorLabel = mb_substr($actor !== null ? $actor->getEmail() : self::SYSTEM_LABEL, 0, 180);
    $this->subjectType = mb_substr($subjectType, 0, 60);
    $this->subjectId = $subjectId;
    $this->subjectUuid = $subjectUuid;
    $this->subjectLabel = mb_substr($subjectLabel !== '' ? $subjectLabel : $subjectType, 0, 255);
    $this->context = $context;
    $this->ipAddress = $ipAddress !== null ? mb_substr($ipAddress, 0, 45) : null;
    $this->occurredAt = $occurredAt ?? new \DateTimeImmutable();
  }

  #[ORM\PreUpdate]
  public function preventUpdate(): void {
    throw new \LogicException('Une ligne du journal d\'activité ne peut pas être modifiée.');
  }

  #[ORM\PreRemove]
  public function preventRemoval(): void {
    throw new \LogicException('Une ligne du journal d\'activité ne peut pas être supprimée.');
  }

  public function getId(): ?int {
    return $this->id;
  }

  public function getOccurredAt(): \DateTimeImmutable {
    return $this->occurredAt;
  }

  public function getAction(): AuditAction {
    return $this->action;
  }

  public function getActor(): ?User {
    return $this->actor;
  }

  public function getActorLabel(): string {
    return $this->actorLabel;
  }

  public function getSubjectType(): string {
    return $this->subjectType;
  }

  public function getSubjectId(): ?int {
    return $this->subjectId;
  }

  public function getSubjectUuid(): ?Uuid {
    return $this->subjectUuid;
  }

  public function getSubjectLabel(): string {
    return $this->subjectLabel;
  }

  /**
   * @return array<string, mixed>
   */
  public function getContext(): array {
    return $this->context;
  }

  public function getIpAddress(): ?string {
    return $this->ipAddress;
  }
}
