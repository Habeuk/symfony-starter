<?php
declare(strict_types = 1);
namespace App\Controller\Api\Admin;

use App\Controller\Api\Traits\ApiJsonTrait;
use App\Controller\Api\Traits\ApiRequestTrait;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\User\UserSuspensionService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Administration des comptes : liste, recherche, suspension, réactivation.
 *
 * La modification et la suppression d'un compte passent par le CRUD générique
 * (tracées au journal par App\EventListener\AdminCrudAuditListener).
 */
#[IsGranted('ROLE_ADMIN')]
#[Route('/api/admin/users')]
final class UserAdminController extends AbstractController {
  use ApiJsonTrait;
  use ApiRequestTrait;

  public function __construct(private readonly UserRepository $userRepository, private readonly UserSuspensionService $suspensionService,
    private readonly LoggerInterface $logger) {}

  /**
   * Liste paginée : ?q=texte &suspended=1 &page= &limit= (50 au plus)
   */
  #[Route('', name: 'api_admin_user_list', methods: [
    'GET'
  ])]
  public function index(Request $request): JsonResponse {
    try {
      $page = $this->queryPositiveInt($request, 'page', 1);
      $limit = $this->queryLimit($request, 20);
      $q = $request->query->getString('q');
      $result = $this->userRepository->findAdminPage($q !== '' ? $q : null, $request->query->getBoolean('suspended'), $page, $limit);
      return $this->json([
        'items' => array_map(static fn (User $account): array => self::present($account), $result['items']),
        'pagination' => $this->pagination($page, $limit, $result['total'])
      ]);
    }
    catch (\Throwable $e) {
      return $this->exceptionResponse($e, $this->logger, 'Admin user list failed');
    }
  }

  /**
   * Corps : {"reason": "…", "until": "2026-12-31T23:59:00+01:00" | null}
   * Sur un compte déjà suspendu : modifie le motif et la date de fin.
   */
  #[Route('/{id}/suspend', name: 'api_admin_user_suspend', methods: [
    'POST'
  ], requirements: [
    'id' => '\d+'
  ])]
  public function suspend(int $id, Request $request, #[CurrentUser] User $admin): JsonResponse {
    $account = $this->userRepository->find($id);
    if (! $account instanceof User) {
      return $this->apiError('Compte introuvable.', Response::HTTP_NOT_FOUND);
    }
    try {
      $body = $this->jsonBody($request);
      $reason = $this->bodyString($body, 'reason', true, User::SUSPENSION_REASON_MAX_LENGTH) ?? '';
      $this->suspensionService->suspend($account, $admin, $reason, $this->bodyDate($body, 'until'));
      return $this->json(self::present($account));
    }
    catch (\Throwable $e) {
      return $this->exceptionResponse($e, $this->logger, 'Admin user suspend failed');
    }
  }

  #[Route('/{id}/reactivate', name: 'api_admin_user_reactivate', methods: [
    'POST'
  ], requirements: [
    'id' => '\d+'
  ])]
  public function reactivate(int $id, #[CurrentUser] User $admin): JsonResponse {
    $account = $this->userRepository->find($id);
    if (! $account instanceof User) {
      return $this->apiError('Compte introuvable.', Response::HTTP_NOT_FOUND);
    }
    try {
      $this->suspensionService->reactivate($account, $admin);
      return $this->json(self::present($account));
    }
    catch (\Throwable $e) {
      return $this->exceptionResponse($e, $this->logger, 'Admin user reactivate failed');
    }
  }

  /**
   * @return array<string, mixed>
   */
  public static function present(User $account): array {
    $suspendedAt = $account->getSuspendedAt();
    return [
      'id' => $account->getId(),
      'uuid' => $account->getUuid()?->toRfc4122(),
      'fullName' => $account->getTitle(),
      'email' => $account->getEmail(),
      'phone' => $account->getPhone(),
      'roles' => $account->getRoles(),
      'isVerified' => $account->isVerified(),
      'isSuperAdmin' => $account->isSuperAdmin(),
      'createdAt' => $account->getCreatedAt()->format(\DateTimeInterface::ATOM),
      'suspension' => $suspendedAt === null ? null : [
        'active' => $account->isSuspended(),
        'at' => $suspendedAt->format(\DateTimeInterface::ATOM),
        'until' => $account->getSuspendedUntil()?->format(\DateTimeInterface::ATOM),
        'reason' => $account->getSuspensionReason(),
        'by' => $account->getSuspendedBy()?->getTitle()
      ]
    ];
  }
}
