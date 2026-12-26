<?php

declare(strict_types=1);

namespace App\Tests\Unit\User;

use App\Entity\User;
use App\Service\User\AccountSuspensionMailer;
use Habeuk\HbkSymfony\Service\SendMails;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * E-mails envoyés au titulaire d'un compte suspendu puis réactivé.
 */
final class AccountSuspensionMailerTest extends TestCase {

  public function testSuspensionMailCarriesTheReasonAndEndDate(): void {
    $account = new User();
    $account->setEmail('awa@example.test');
    $account->firstName = 'Awa';
    $account->lastName = 'Diallo';
    $until = new \DateTimeImmutable('2027-01-15 08:30');
    $account->suspend(new User(), 'Fraude', $until, new \DateTimeImmutable('2026-12-26'));

    $sendMails = $this->createMock(SendMails::class);
    $sendMails->expects(self::once())->method('setTemplate')->with('emails/account/suspended.html.twig');
    $sendMails->expects(self::once())->method('setContexts')->with(self::callback(static function (array $context) use ($until): bool {
      return $context['reason'] === 'Fraude' && $context['until'] === $until && $context['userName'] === 'Awa Diallo'
        && str_contains((string) $context['message'], 'Motif : Fraude');
    }));
    $sendMails->expects(self::once())->method('sendCustom')->with('awa@example.test', 'Awa Diallo', 'Votre compte est suspendu', null)->willReturn(true);

    (new AccountSuspensionMailer($sendMails, new NullLogger()))->suspended($account);
  }

  public function testReactivationMailUsesTheAddressWhenThereIsNoName(): void {
    $account = new User();
    $account->setEmail('membre@example.test');

    $sendMails = $this->createMock(SendMails::class);
    $sendMails->expects(self::once())->method('setTemplate')->with('emails/account/reactivated.html.twig');
    $sendMails->expects(self::once())->method('setContexts')->with(['userName' => null]);
    $sendMails->expects(self::once())->method('sendCustom')->with('membre@example.test', 'membre@example.test', 'Votre compte est réactivé', null)->willReturn(false);

    // Un échec d'envoi est journalisé, sans exception.
    (new AccountSuspensionMailer($sendMails, new NullLogger()))->reactivated($account);
  }
}
