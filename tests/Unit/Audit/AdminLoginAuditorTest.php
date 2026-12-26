<?php

declare(strict_types=1);

namespace App\Tests\Unit\Audit;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\Audit\AdminLoginAuditor;
use App\Tests\Support\EntityIdTrait;
use App\Tests\Support\SpyAuditLogger;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Connexions administrateurs au journal : seuls les comptes administrateurs existants.
 */
final class AdminLoginAuditorTest extends TestCase {
  use EntityIdTrait;

  private static function user(int $id, bool $admin): User {
    $user = self::withId(new User(), $id);
    $user->setEmail($admin ? 'admin@example.test' : 'membre@example.test');
    $user->setRoles($admin ? ['ROLE_ADMIN'] : ['ROLE_USER']);
    return $user;
  }

  public function testOnlyAdminLoginsAreRecorded(): void {
    [$auditor, $audit] = $this->auditor(null);
    $admin = self::user(1, true);

    $auditor->success(self::user(2, false), AdminLoginAuditor::METHOD_PASSWORD);
    $auditor->success($admin, AdminLoginAuditor::METHOD_CODE);

    self::assertSame(['auth.admin_login'], $audit->actions());
    self::assertSame($admin, $audit->logs[0]->getActor());
    self::assertSame(['method' => 'code'], $audit->logs[0]->getContext());
  }

  public function testFailuresAreRecordedForExistingAdminAccountsOnly(): void {
    [$auditor, $audit] = $this->auditor(self::user(1, true));
    $auditor->failure('admin@example.test', AdminLoginAuditor::METHOD_PASSWORD, 'Invalid credentials.');

    self::assertSame(['auth.admin_login_failed'], $audit->actions());
    // L'auteur n'est pas authentifié : seul le compte visé est connu.
    self::assertNull($audit->logs[0]->getActor());
    self::assertSame(1, $audit->logs[0]->getSubjectId());

    [$auditor, $audit] = $this->auditor(null);
    $auditor->failure('inconnu@example.test', AdminLoginAuditor::METHOD_PASSWORD, 'Invalid credentials.');
    $auditor->failure('', AdminLoginAuditor::METHOD_CODE, 'Code invalide');
    self::assertSame([], $audit->logs);

    [$auditor, $audit] = $this->auditor(self::user(2, false));
    $auditor->failure('membre@example.test', AdminLoginAuditor::METHOD_PASSWORD, 'Invalid credentials.');
    self::assertSame([], $audit->logs);
  }

  /**
   * @return array{AdminLoginAuditor, SpyAuditLogger}
   */
  private function auditor(?User $found): array {
    $users = self::createStub(UserRepository::class);
    $users->method('findOneBy')->willReturn($found);
    $audit = new SpyAuditLogger();
    return [new AdminLoginAuditor($audit, $users, new NullLogger()), $audit];
  }
}
