<?php

declare(strict_types=1);

namespace App\Tests\Unit\User;

use App\Entity\User;
use App\Security\RefreshTokenRevoker;
use App\Service\User\AccountSuspensionMailer;
use App\Service\User\UserSuspensionService;
use App\Tests\Support\EntityIdTrait;
use App\Tests\Support\SpyAuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Règles et effets de la suspension, sans base de données.
 */
final class UserSuspensionServiceTest extends TestCase {
  use EntityIdTrait;

  private const NOW = '2026-12-26 10:00';

  private ?SpyAuditLogger $spy = null;

  private function audit(): SpyAuditLogger {
    self::assertNotNull($this->spy, 'Appeler service() avant audit().');
    return $this->spy;
  }

  /** @var list<string> */
  private array $events = [];

  private static function account(int $id, string ...$roles): User {
    $user = self::withId(new User(), $id);
    $user->setEmail("compte{$id}@example.test");
    $user->setRoles($roles === [] ? ['ROLE_USER'] : $roles);
    return $user;
  }

  private function service(): UserSuspensionService {
    $this->spy = new SpyAuditLogger();
    $this->events = [];
    $em = self::createStub(EntityManagerInterface::class);
    $revoker = self::createStub(RefreshTokenRevoker::class);
    $revoker->method('revokeFor')->willReturnCallback(function (User $u): int {
      $this->events[] = 'revoke:' . $u->getId();
      return 1;
    });
    $mailer = self::createStub(AccountSuspensionMailer::class);
    $mailer->method('suspended')->willReturnCallback(function (User $u): void {
      $this->events[] = 'mail-suspended:' . $u->getId();
    });
    $mailer->method('reactivated')->willReturnCallback(function (User $u): void {
      $this->events[] = 'mail-reactivated:' . $u->getId();
    });
    return new UserSuspensionService($em, $revoker, $mailer, $this->spy, new NullLogger());
  }

  public function testSuspensionRevokesSessionsMailsAndIsAudited(): void {
    $service = $this->service();
    $account = self::account(2);
    $admin = self::account(1, 'ROLE_ADMIN');
    $until = new \DateTimeImmutable('2027-01-26');

    $service->suspend($account, $admin, '<b>Fraude</b> avérée', $until, new \DateTimeImmutable(self::NOW));

    self::assertTrue($account->isSuspended(new \DateTimeImmutable(self::NOW)));
    self::assertSame('Fraude avérée', $account->getSuspensionReason());
    self::assertSame(['revoke:2', 'mail-suspended:2'], $this->events);
    self::assertSame(['user.suspended'], $this->audit()->actions());
    self::assertSame($admin, $this->audit()->logs[0]->getActor());
    self::assertSame('Fraude avérée', $this->audit()->logs[0]->getContext()['reason'] ?? null);
  }

  public function testUpdatingASuspensionIsAuditedAsAnUpdate(): void {
    $service = $this->service();
    $account = self::account(2);
    $admin = self::account(1, 'ROLE_ADMIN');
    $now = new \DateTimeImmutable(self::NOW);

    $service->suspend($account, $admin, 'Premier motif', null, $now);
    $service->suspend($account, $admin, 'Motif précisé', new \DateTimeImmutable('2027-02-01'), $now);

    self::assertSame(['user.suspended', 'user.suspension_updated'], $this->audit()->actions());
    self::assertSame('Motif précisé', $account->getSuspensionReason());
  }

  public function testReactivationMailsAndIsAudited(): void {
    $service = $this->service();
    $account = self::account(2);
    $admin = self::account(1, 'ROLE_ADMIN');
    $service->suspend($account, $admin, 'Motif', null, new \DateTimeImmutable(self::NOW));

    $service->reactivate($account, $admin);

    self::assertFalse($account->isSuspended());
    self::assertSame(['user.suspended', 'user.reactivated'], $this->audit()->actions());
    self::assertSame(['previousReason' => 'Motif'], $this->audit()->logs[1]->getContext());
    self::assertSame('mail-reactivated:2', $this->events[2] ?? null);
  }

  public function testReactivatingAnAccountThatIsNotSuspendedIsRefused(): void {
    $this->expectException(\DomainException::class);
    $this->service()->reactivate(self::account(2), self::account(1, 'ROLE_ADMIN'));
  }

  /**
   * @return iterable<string, array{\Closure(): array{User, User, string, ?\DateTimeImmutable}, class-string<\Throwable>}>
   */
  public static function forbiddenSuspensions(): iterable {
    yield 'auteur non administrateur' => [fn () => [self::account(2), self::account(1), 'Motif', null], \DomainException::class];
    yield 'soi-même' => [function () {
      $admin = self::account(1, 'ROLE_ADMIN');
      return [$admin, $admin, 'Motif', null];
    }, \DomainException::class];
    yield 'super-administrateur' => [fn () => [self::account(2, 'ROLE_ADMIN', 'ROLE_SUPER_ADMIN'), self::account(1, 'ROLE_ADMIN'), 'Motif', null], \DomainException::class];
    yield 'motif vide' => [fn () => [self::account(2), self::account(1, 'ROLE_ADMIN'), '  <p></p> ', null], \InvalidArgumentException::class];
    yield 'motif trop long' => [fn () => [self::account(2), self::account(1, 'ROLE_ADMIN'), str_repeat('a', User::SUSPENSION_REASON_MAX_LENGTH + 1), null], \InvalidArgumentException::class];
    yield 'date passée' => [fn () => [self::account(2), self::account(1, 'ROLE_ADMIN'), 'Motif', new \DateTimeImmutable('2026-12-25')], \InvalidArgumentException::class];
  }

  /**
   * @param \Closure(): array{User, User, string, ?\DateTimeImmutable} $arguments
   * @param class-string<\Throwable> $exception
   */
  #[DataProvider('forbiddenSuspensions')]
  public function testForbiddenSuspensionChangesNothing(\Closure $arguments, string $exception): void {
    $service = $this->service();
    [$account, $admin, $reason, $until] = $arguments();
    try {
      $service->suspend($account, $admin, $reason, $until, new \DateTimeImmutable(self::NOW));
      self::fail('Une exception était attendue.');
    }
    catch (\Throwable $e) {
      self::assertInstanceOf($exception, $e);
    }
    self::assertNull($account->getSuspendedAt());
    self::assertSame([], $this->audit()->actions());
    self::assertSame([], $this->events);
  }
}
