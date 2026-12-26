<?php

declare(strict_types=1);

namespace App\Tests\Unit\Audit;

use App\Entity\AuditLog;
use App\Entity\User;
use App\Enum\AuditAction;
use App\EventListener\AdminCrudAuditListener;
use App\Service\Audit\AuditLogger;
use App\Service\Audit\AuditSubjectInterface;
use App\Tests\Support\EntityIdTrait;
use PHPUnit\Framework\TestCase;

/**
 * Journal d'activité : ligne immuable, libellés figés, contexte sans secret.
 */
final class AuditLogTest extends TestCase {
  use EntityIdTrait;

  private static function user(int $id, string $email, bool $admin = false): User {
    $user = self::withId(new User(), $id);
    $user->setEmail($email);
    $user->setRoles($admin ? ['ROLE_ADMIN'] : ['ROLE_USER']);
    return $user;
  }

  public function testEntryIsImmutable(): void {
    $log = new AuditLog(AuditAction::USER_UPDATED_BY_ADMIN, null, 'User', 2, null, 'membre@example.test');

    self::assertSame(AuditLog::SYSTEM_LABEL, $log->getActorLabel());
    try {
      $log->preventUpdate();
      self::fail('Une ligne du journal ne doit pas être modifiable.');
    }
    catch (\LogicException) {
    }
    $this->expectException(\LogicException::class);
    $log->preventRemoval();
  }

  public function testLabelsAreFrozenAndTruncated(): void {
    $admin = self::user(1, 'admin@example.test', true);
    $log = new AuditLog(AuditAction::USER_UPDATED_BY_ADMIN, $admin, 'User', 5, null, str_repeat('x', 300));

    self::assertSame('admin@example.test', $log->getActorLabel());
    self::assertSame(255, mb_strlen($log->getSubjectLabel()));
    self::assertSame('User', (new AuditLog(AuditAction::USER_UPDATED_BY_ADMIN, null, 'User', 5, null, ''))->getSubjectLabel());
  }

  public function testContextNeverKeepsSecretsAndIsSerializable(): void {
    $clean = AuditLogger::clean([
      'plainPassword' => 'secret',
      'refresh_token' => 'abc',
      'until' => new \DateTimeImmutable('2030-01-01T00:00:00+00:00'),
      'from' => AuditAction::ADMIN_LOGIN,
      'nested' => ['password' => 'x', 'ok' => 1],
      'object' => new \stdClass(),
    ]);

    self::assertSame([
      'until' => '2030-01-01T00:00:00+00:00',
      'from' => 'auth.admin_login',
      'nested' => ['ok' => 1],
      'object' => 'stdClass',
    ], $clean);
  }

  public function testSubjectDescription(): void {
    $member = self::user(7, 'membre@example.test');
    self::assertSame('User', AuditLogger::subjectType($member));
    self::assertSame('membre@example.test', AuditLogger::subjectLabel($member));
    self::assertSame(7, AuditLogger::subjectId($member));

    $labelled = new class () implements AuditSubjectInterface {
      public function getAuditLabel(): string {
        return 'Facture F-001';
      }
    };
    self::assertSame('Facture F-001', AuditLogger::subjectLabel($labelled));

    $titled = new class () {
      public function getId(): int {
        return 3;
      }

      public function getTitle(): string {
        return 'Article de blog';
      }
    };
    self::assertSame('Article de blog', AuditLogger::subjectLabel($titled));

    $anonymous = new class () {
      public function getId(): int {
        return 9;
      }
    };
    self::assertStringEndsWith(' n° 9', AuditLogger::subjectLabel($anonymous));
  }

  public function testActionsHaveLabelAndFamily(): void {
    foreach (AuditAction::cases() as $action) {
      self::assertNotSame('', $action->getLabel());
      self::assertStringStartsWith($action->family() . '.', $action->value);
    }
  }

  public function testCrudListenerRules(): void {
    $admin = self::user(1, 'admin@example.test', true);
    $member = self::user(2, 'membre@example.test');
    $other = self::user(3, 'autre@example.test');

    self::assertTrue(AdminCrudAuditListener::isAdminActingOnOther($admin, $member));
    self::assertFalse(AdminCrudAuditListener::isAdminActingOnOther($admin, $admin), 'Son propre compte : pas une action d\'administration.');
    self::assertFalse(AdminCrudAuditListener::isAdminActingOnOther($other, $member));
    self::assertFalse(AdminCrudAuditListener::isAdminActingOnOther(null, $member));
    // Champs techniques ignorés.
    self::assertSame(['email', 'password'], AdminCrudAuditListener::watchedUserFields(['updatedAt', 'password', 'email', 'resetToken']));
    self::assertSame(
      ['currency' => ['from' => 'XAF', 'to' => 'EUR']],
      AdminCrudAuditListener::changes(['currency' => ['XAF', 'EUR'], 'updatedAt' => [null, new \DateTimeImmutable()], 'apiToken' => ['a', 'b']])
    );
  }
}
