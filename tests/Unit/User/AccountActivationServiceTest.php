<?php

declare(strict_types=1);

namespace App\Tests\Unit\User;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\User\AccountActivationService;
use Habeuk\HbkSymfony\Security\EmailVerifier;
use PHPUnit\Framework\TestCase;

/**
 * Envoi et renvoi du lien d'activation.
 */
final class AccountActivationServiceTest extends TestCase {

  private static function user(bool $verified): User {
    $user = new User();
    $user->setEmail('membre@example.test');
    $user->setIsVerified($verified);
    return $user;
  }

  private function service(?User $found, int $expectedSends, ?string $expectedEmail = null): AccountActivationService {
    $repository = $this->createMock(UserRepository::class);
    if ($expectedEmail === null) {
      $repository->expects(self::never())->method('findOneBy');
    }
    else {
      $repository->expects(self::once())->method('findOneBy')->with(['email' => $expectedEmail])->willReturn($found);
    }
    $verifier = $this->createMock(EmailVerifier::class);
    $verifier->expects(self::exactly($expectedSends))->method('sendEmailConfirmation')->with(AccountActivationService::VERIFY_ROUTE, self::isInstanceOf(User::class));
    return new AccountActivationService($repository, $verifier);
  }

  public function testSendActivationLinkUsesTheVerificationRoute(): void {
    $this->service(null, 1)->sendActivationLink(self::user(false));
  }

  public function testResendSendsALinkToAnInactiveAccount(): void {
    self::assertTrue($this->service(self::user(false), 1, 'membre@example.test')->resend('  membre@example.test '));
  }

  public function testResendDoesNothingForAnAlreadyActivatedAccount(): void {
    self::assertFalse($this->service(self::user(true), 0, 'membre@example.test')->resend('membre@example.test'));
  }

  public function testResendDoesNothingForAnUnknownAddress(): void {
    self::assertFalse($this->service(null, 0, 'inconnu@example.test')->resend('inconnu@example.test'));
  }

  public function testResendIgnoresAnInvalidAddressWithoutQueryingTheDatabase(): void {
    self::assertFalse($this->service(null, 0)->resend('pas-une-adresse'));
    self::assertFalse($this->service(null, 0)->resend(''));
  }
}
