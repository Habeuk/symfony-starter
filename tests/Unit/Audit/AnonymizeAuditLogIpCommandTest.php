<?php

declare(strict_types=1);

namespace App\Tests\Unit\Audit;

use App\Command\AnonymizeAuditLogIpCommand;
use PHPUnit\Framework\TestCase;

/**
 * Conservation des adresses IP du journal : 12 mois.
 */
final class AnonymizeAuditLogIpCommandTest extends TestCase {

  public function testCutoffIsTwelveMonthsBefore(): void {
    $cutoff = AnonymizeAuditLogIpCommand::cutoff(new \DateTimeImmutable('2026-12-26 10:00:00'));
    self::assertSame('2025-12-26 10:00:00', $cutoff->format('Y-m-d H:i:s'));
  }
}
