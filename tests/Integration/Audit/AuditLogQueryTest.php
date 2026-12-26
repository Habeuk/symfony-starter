<?php

declare(strict_types=1);

namespace App\Tests\Integration\Audit;

use App\Controller\Api\Admin\AuditLogController;
use App\Enum\AuditAction;
use App\Repository\AuditLogRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Filtres de l'écran « Journal d'activité » : lecture de la requête HTTP et requête Doctrine.
 * La base n'est pas interrogée.
 */
final class AuditLogQueryTest extends KernelTestCase {

  public function testRequestFiltersAreParsed(): void {
    $filters = AuditLogController::filters(new Request([
      'family' => 'user',
      'subjectType' => 'User',
      'subjectId' => '12',
      'from' => '2026-12-01',
      'to' => '2026-12-31',
      'q' => 'vendeur',
    ]));

    self::assertContains(AuditAction::USER_UPDATED_BY_ADMIN, $filters['actions'] ?? []);
    self::assertNotContains(AuditAction::ADMIN_LOGIN, $filters['actions'] ?? []);
    self::assertSame(12, $filters['subjectId'] ?? null);
    // « au » inclus : borne exclusive au lendemain.
    self::assertSame('2027-01-01', ($filters['to'] ?? null)?->format('Y-m-d'));

    // Action hors de la famille demandée : aucun résultat.
    self::assertSame(['nothing' => true], AuditLogController::filters(new Request(['family' => 'auth', 'action' => 'user.updated_by_admin'])));
  }

  public function testInvalidFiltersAreRefused(): void {
    $this->expectException(\InvalidArgumentException::class);
    AuditLogController::filters(new Request(['action' => 'user.unknown']));
  }

  public function testQueryIsValid(): void {
    self::bootKernel();
    $repository = self::getContainer()->get(AuditLogRepository::class);
    self::assertInstanceOf(AuditLogRepository::class, $repository);

    $sql = $repository->createFilteredQueryBuilder([
      'actions' => [AuditAction::USER_UPDATED_BY_ADMIN],
      'actorId' => 9,
      'subjectType' => 'User',
      'subjectId' => 2,
      'from' => new \DateTimeImmutable('2026-12-01'),
      'to' => new \DateTimeImmutable('2027-01-01'),
      'search' => 'vend%eur',
    ])->getQuery()->getSQL();
    $sql = is_array($sql) ? implode(' ', $sql) : $sql;

    self::assertStringContainsString('audit_log', $sql);
    self::assertStringContainsString('actor_id', $sql);
    self::assertStringContainsString('ORDER BY', $sql);
    // Recherche insensible à la casse et aux accents.
    self::assertStringContainsString('TRANSLATE(LOWER(', $sql);
    self::assertStringContainsString('1 = 0', $repository->createFilteredQueryBuilder(['nothing' => true])->getDQL());
  }
}
