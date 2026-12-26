<?php

declare(strict_types=1);

namespace App\Tests\Functional\User;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

/**
 * Modèle de l'e-mail d'activation (registration/confirmation_email.html.twig).
 */
final class ActivationEmailTemplateTest extends KernelTestCase {

  /** @param array<string, mixed> $context */
  private static function render(array $context): string {
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);
    return $twig->render('registration/confirmation_email.html.twig', $context + [
      'signedUrl' => 'https://api.example.test/api/verify/email?uuid=abc&signature=xyz',
      'expiresAtMessageKey' => '%count% hour|%count% hours',
      'expiresAtMessageData' => ['%count%' => 1],
      'subject' => 'Veuillez confirmer votre adresse e-mail',
      'email_from_name' => 'Mon application'
    ]);
  }

  public function testContainsTheSignedLinkAndItsLifetime(): void {
    $html = self::render(['userName' => 'Awa Diallo']);

    self::assertStringContainsString('href="https://api.example.test/api/verify/email?uuid=abc&amp;signature=xyz"', $html);
    self::assertStringContainsString('Bonjour Awa Diallo,', $html);
    self::assertStringContainsString('Mon application', $html);
    self::assertMatchesRegularExpression('/expire dans\s*<strong>[^<]*1[^<]*<\/strong>/', $html);
  }

  public function testGreetsWithoutANameWhenNoneIsKnown(): void {
    self::assertStringContainsString('Bonjour,', self::render(['userName' => null]));
  }
}
