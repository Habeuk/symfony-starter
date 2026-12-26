<?php

declare(strict_types=1);

namespace App\Controller\Api\Traits;

use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Petits utilitaires communs aux contrôleurs API applicatifs.
 */
trait ApiJsonTrait {

  /**
   * @return array<string, mixed>
   */
  protected function jsonBody(Request $request): array {
    $content = $request->getContent();
    if (trim($content) === '') {
      return [];
    }
    $data = json_decode($content, true);
    if (!is_array($data)) {
      throw new \InvalidArgumentException('Le corps de la requête doit être un objet JSON valide.');
    }
    return $data;
  }

  /**
   * @param array<string, mixed> $extra
   */
  protected function apiError(string $message, int $status = Response::HTTP_BAD_REQUEST, array $extra = []): JsonResponse {
    return new JsonResponse(['error' => $message] + $extra, $status);
  }

  /**
   * @param array<string, mixed> $extra
   */
  protected function exceptionResponse(\Throwable $exception, LoggerInterface $logger, string $context, array $extra = []): JsonResponse {
    if ($exception instanceof \InvalidArgumentException) {
      return $this->apiError($exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY, $extra);
    }
    if ($exception instanceof \DomainException) {
      return $this->apiError($exception->getMessage(), Response::HTTP_CONFLICT, $extra);
    }
    if ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() < 500) {
      $response = $this->apiError($exception->getMessage(), $exception->getStatusCode(), $extra);
      $response->headers->add($exception->getHeaders());
      return $response;
    }
    $logger->error($context, [
      'exception' => $exception::class,
      'message' => $exception->getMessage()
    ]);
    return $this->apiError('Une erreur interne s\'est produite.', Response::HTTP_INTERNAL_SERVER_ERROR, $extra);
  }

  /**
   * @return array{page: int, limit: int, total: int, pages: int}
   */
  protected function pagination(int $page, int $limit, int $total): array {
    return [
      'page' => $page,
      'limit' => $limit,
      'total' => $total,
      'pages' => $total > 0 ? (int) ceil($total / $limit) : 0
    ];
  }

}
