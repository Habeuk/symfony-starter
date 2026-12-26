<?php

declare(strict_types=1);

namespace App\Tests\Functional\User;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

/**
 * Modèles des e-mails de suspension et de réactivation (templates/emails/account/).
 */
final class AccountEmailTemplatesTest extends KernelTestCase {

  /** @param array<string, mixed> $context */
  private static function render(string $template, array $context): string {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    return $twig->render($template, $context + ['subject' => 'Sujet', 'email_from_name' => 'Mon application']);
  }

  public function testSuspendedWithEndDateAndReason(): void {
    $html = self::render('emails/account/suspended.html.twig', [
      'userName' => 'Awa Diallo',
      'until' => new \DateTimeImmutable('2027-01-15 08:30'),
      'reason' => 'Fraude <script>',
      'message' => ''
    ]);

    self::assertStringContainsString('Bonjour Awa Diallo,', $html);
    self::assertStringContainsString('jusqu\'au <strong>15/01/2027 à 08:30</strong>', $html);
    // Le motif est échappé.
    self::assertStringContainsString('Fraude &lt;script&gt;', $html);
  }

  public function testSuspendedWithoutEndDate(): void {
    $html = self::render('emails/account/suspended.html.twig', ['userName' => null, 'until' => null, 'reason' => null, 'message' => '']);

    self::assertStringContainsString('Bonjour,', $html);
    self::assertStringContainsString('jusqu\'à sa réactivation', $html);
    self::assertStringNotContainsString('Motif', $html);
  }

  public function testReactivated(): void {
    self::assertStringContainsString('vous pouvez vous connecter', self::render('emails/account/reactivated.html.twig', ['userName' => null]));
  }
}
