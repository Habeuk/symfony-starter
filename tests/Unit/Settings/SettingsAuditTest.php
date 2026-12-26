<?php

declare(strict_types=1);

namespace App\Tests\Unit\Settings;

use App\Entity\AuditLog;
use App\Entity\SettingsApp;
use App\Entity\User;
use App\EventListener\AdminCrudAuditListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\UnitOfWork;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Création et modification des réglages inscrites au journal d'activité (onFlush).
 */
final class SettingsAuditTest extends TestCase {

  /**
   * @param list<object> $updates
   * @param list<object> $insertions
   * @param array<string, array{0: mixed, 1: mixed}> $changeSet
   * @return list<AuditLog>
   */
  private static function flush(array $updates, array $insertions, array $changeSet): array {
    /** @var list<AuditLog> $logs */
    $logs = [];
    $uow = self::createStub(UnitOfWork::class);
    $uow->method('getScheduledEntityUpdates')->willReturn($updates);
    $uow->method('getScheduledEntityInsertions')->willReturn($insertions);
    $uow->method('getScheduledEntityDeletions')->willReturn([]);
    $uow->method('getEntityChangeSet')->willReturn($changeSet);
    $em = self::createStub(EntityManagerInterface::class);
    $em->method('getUnitOfWork')->willReturn($uow);
    $em->method('getClassMetadata')->willReturn(new ClassMetadata(AuditLog::class));
    $em->method('persist')->willReturnCallback(static function (object $o) use (&$logs): void {
      if ($o instanceof AuditLog) {
        $logs[] = $o;
      }
    });

    $admin = new User();
    $admin->setEmail('admin@example.test');
    $admin->setRoles(['ROLE_ADMIN']);
    $security = self::createStub(Security::class);
    $security->method('getUser')->willReturn($admin);

    (new AdminCrudAuditListener($security, new RequestStack()))->onFlush(new OnFlushEventArgs($em));
    return $logs;
  }

  public function testUpdateRecordsOldAndNewValues(): void {
    $logs = self::flush([(new SettingsApp())->setCurrency('EUR')], [], [
      'currency' => ['XAF', 'EUR'],
      'updatedAt' => [new \DateTimeImmutable('-1 day'), new \DateTimeImmutable()],
    ]);

    self::assertCount(1, $logs);
    self::assertSame('settings.updated', $logs[0]->getAction()->value);
    self::assertSame(['changes' => ['currency' => ['from' => 'XAF', 'to' => 'EUR']]], $logs[0]->getContext());
    self::assertSame('admin@example.test', $logs[0]->getActor()?->getEmail());
  }

  public function testOnlyTechnicalChangesAreNotRecorded(): void {
    self::assertSame([], self::flush([new SettingsApp()], [], ['updatedAt' => [new \DateTimeImmutable('-1 day'), new \DateTimeImmutable()]]));
  }

  public function testCreationIsRecorded(): void {
    $logs = self::flush([], [(new SettingsApp())->setCurrency('XAF')], []);

    self::assertCount(1, $logs);
    self::assertSame(['created' => true, 'currency' => 'XAF'], $logs[0]->getContext());
  }
}
