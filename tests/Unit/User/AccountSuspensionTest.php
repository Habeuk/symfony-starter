<?php

declare(strict_types=1);

namespace App\Tests\Unit\User;

use App\Entity\User;
use App\Security\UserChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;

/**
 * État de suspension d'un compte et refus de connexion.
 */
final class AccountSuspensionTest extends TestCase {

  private static function user(bool $verified = true): User {
    $user = new User();
    $user->setEmail('membre@example.test');
    $user->setIsVerified($verified);
    return $user;
  }

  public function testSuspensionWithoutEndDateLastsUntilReactivation(): void {
    $user = self::user();
    $admin = self::user();
    self::assertFalse($user->isSuspended());

    $user->suspend($admin, '  Spam répété  ');
    self::assertTrue($user->isSuspended(new \DateTimeImmutable('+10 years')));
    self::assertSame('Spam répété', $user->getSuspensionReason());
    self::assertSame($admin, $user->getSuspendedBy());
    self::assertNull($user->getSuspendedUntil());

    $user->reactivate();
    self::assertFalse($user->isSuspended());
    self::assertNull($user->getSuspendedAt());
    self::assertNull($user->getSuspensionReason());
    self::assertNull($user->getSuspendedBy());
  }

  public function testTemporarySuspensionEndsOnItsOwn(): void {
    $user = self::user();
    $now = new \DateTimeImmutable('2026-12-26 10:00');
    $user->suspend(self::user(), 'Pause', new \DateTimeImmutable('2026-12-31 10:00'), $now);

    self::assertTrue($user->isSuspended($now));
    self::assertFalse($user->isSuspended(new \DateTimeImmutable('2026-12-31 10:00')));
    // La suspension reste enregistrée (filtre « suspendus ») jusqu'à réactivation.
    self::assertNotNull($user->getSuspendedAt());
  }

  public function testReasonIsTruncated(): void {
    $user = self::user();
    $user->suspend(self::user(), str_repeat('a', User::SUSPENSION_REASON_MAX_LENGTH + 50));
    self::assertSame(User::SUSPENSION_REASON_MAX_LENGTH, mb_strlen((string) $user->getSuspensionReason()));
  }

  public function testSuspendedAccountCannotAuthenticate(): void {
    $user = self::user();
    $user->suspend(self::user(), 'Fraude', new \DateTimeImmutable('2027-01-15 08:30'), new \DateTimeImmutable('2026-12-26'));

    try {
      (new UserChecker())->checkPreAuth($user);
      self::fail('Un compte suspendu doit être refusé.');
    }
    catch (CustomUserMessageAccountStatusException $e) {
      self::assertSame('Votre compte est suspendu jusqu’au 15/01/2027 à 08:30. Motif : Fraude', $e->getMessageKey());
    }
  }

  public function testUnverifiedAccountIsRefused(): void {
    $this->expectException(CustomUserMessageAccountStatusException::class);
    $this->expectExceptionMessage(UserChecker::NOT_ACTIVATED_MESSAGE);
    (new UserChecker())->checkPreAuth(self::user(false));
  }

  public function testActiveAccountIsAccepted(): void {
    $this->expectNotToPerformAssertions();
    (new UserChecker())->checkPreAuth(self::user());
  }

  public function testMessageWithoutEndDateOrReason(): void {
    $user = self::user();
    $user->suspend(self::user(), '');
    self::assertSame('Votre compte est suspendu.', UserChecker::suspensionMessage($user));
  }
}
