<?php

declare(strict_types=1);

namespace App\Controller\Api\Admin;

use App\Controller\Api\Traits\ApiJsonTrait;
use App\Controller\Api\Traits\ApiRequestTrait;
use App\Entity\AuditLog;
use App\Enum\AuditAction;
use App\Repository\AuditLogRepository;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Journal d'activité, lecture seule pour les administrateurs.
 * Aucune route d'écriture : les lignes sont créées par AuditLogger uniquement.
 */
#[IsGranted('ROLE_ADMIN')]
#[Route('/api/admin/audit-logs')]
final class AuditLogController extends AbstractController {
  use ApiJsonTrait;
  use ApiRequestTrait;

  public function __construct(
    private readonly AuditLogRepository $auditLogRepository,
    private readonly LoggerInterface $logger
  ) {}

  /**
   * ?action=user.suspended,user.reactivated &family=user &actor=ID &subjectType=User &subjectId=ID
   * &from=2026-12-01 &to=2026-12-31 (inclus) &q=texte &page= &limit=
   */
  #[Route('', name: 'api_admin_audit_log_list', methods: ['GET'])]
  public function index(Request $request): JsonResponse {
    try {
      $page = $this->queryPositiveInt($request, 'page', 1);
      $limit = $this->queryLimit($request, 30, 100);
      $result = $this->auditLogRepository->findPage(self::filters($request), $page, $limit);
      return $this->json([
        'items' => array_map(static fn (AuditLog $log): array => self::present($log), $result['items']),
        'pagination' => $this->pagination($page, $limit, $result['total'])
      ]);
    }
    catch (\Throwable $e) {
      return $this->exceptionResponse($e, $this->logger, 'Audit log list failed');
    }
  }

  /**
   * Actions et familles disponibles (filtres de l'écran).
   */
  #[Route('/actions', name: 'api_admin_audit_log_actions', methods: ['GET'])]
  public function actions(): JsonResponse {
    return $this->json(array_map(static fn (AuditAction $a): array => [
      'value' => $a->value,
      'label' => $a->getLabel(),
      'family' => $a->family()
    ], AuditAction::cases()));
  }

  #[Route('/{id}', name: 'api_admin_audit_log_show', methods: ['GET'], requirements: ['id' => '\d+'])]
  public function show(int $id): JsonResponse {
    $log = $this->auditLogRepository->find($id);
    if (!$log instanceof AuditLog) {
      return $this->apiError('Entrée introuvable.', Response::HTTP_NOT_FOUND);
    }
    return $this->json(self::present($log));
  }

  /**
   * @return array{actions?: list<AuditAction>, actorId?: int|null, subjectType?: string|null, subjectId?: int|null, from?: \DateTimeImmutable|null, to?: \DateTimeImmutable|null, search?: string|null, nothing?: bool}
   */
  public static function filters(Request $request): array {
    $actions = [];
    foreach (array_filter(explode(',', $request->query->getString('action')), static fn (string $v): bool => trim($v) !== '') as $value) {
      $actions[] = AuditAction::tryFrom(trim($value)) ?? throw new \InvalidArgumentException(sprintf('Action inconnue : %s.', $value));
    }
    $family = $request->query->getString('family');
    if ($family !== '') {
      $inFamily = array_values(array_filter(AuditAction::cases(), static fn (AuditAction $a): bool => $a->family() === $family));
      if ($inFamily === []) {
        throw new \InvalidArgumentException(sprintf('Famille inconnue : %s.', $family));
      }
      // Famille et actions : intersection (vide = aucun résultat).
      $actions = $actions === [] ? $inFamily : array_values(array_filter($actions, static fn (AuditAction $a): bool => in_array($a, $inFamily, true)));
      if ($actions === []) {
        return ['nothing' => true];
      }
    }
    return [
      'actions' => $actions,
      'actorId' => self::optionalId($request, 'actor'),
      'subjectType' => $request->query->getString('subjectType') !== '' ? $request->query->getString('subjectType') : null,
      'subjectId' => self::optionalId($request, 'subjectId'),
      'from' => self::date($request, 'from'),
      'to' => self::date($request, 'to')?->modify('+1 day'),
      'search' => $request->query->getString('q') !== '' ? $request->query->getString('q') : null,
    ];
  }

  /**
   * @return array<string, mixed>
   */
  public static function present(AuditLog $log): array {
    return [
      'id' => $log->getId(),
      'occurredAt' => $log->getOccurredAt()->format(\DateTimeInterface::ATOM),
      'action' => ['value' => $log->getAction()->value, 'label' => $log->getAction()->getLabel(), 'family' => $log->getAction()->family()],
      'actor' => ['id' => $log->getActor()?->getId(), 'label' => $log->getActorLabel()],
      'subject' => [
        'type' => $log->getSubjectType(),
        'id' => $log->getSubjectId(),
        'uuid' => $log->getSubjectUuid()?->toRfc4122(),
        'label' => $log->getSubjectLabel()
      ],
      'context' => $log->getContext(),
      'ipAddress' => $log->getIpAddress()
    ];
  }

  private static function optionalId(Request $request, string $name): ?int {
    $value = $request->query->getString($name);
    if ($value === '') {
      return null;
    }
    if (!ctype_digit($value)) {
      throw new \InvalidArgumentException(sprintf('Paramètre %s invalide.', $name));
    }
    return (int) $value;
  }

  private static function date(Request $request, string $name): ?\DateTimeImmutable {
    $value = $request->query->getString($name);
    if ($value === '') {
      return null;
    }
    $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if ($date === false) {
      throw new \InvalidArgumentException(sprintf('Date %s invalide (AAAA-MM-JJ attendu).', $name));
    }
    return $date;
  }
}
