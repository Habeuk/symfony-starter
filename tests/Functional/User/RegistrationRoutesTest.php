<?php

declare(strict_types=1);

namespace App\Tests\Functional\User;

use App\Controller\Api\Auth\RegistrationController;
use App\Service\User\AccountActivationService;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Routes publiques d'inscription : accès sans JWT, garde-fous, limites de débit.
 *
 * Aucune base de données n'est utilisée : les cas testés s'arrêtent avant tout
 * accès aux données, ou le service d'activation est remplacé par un double.
 */
final class RegistrationRoutesTest extends WebTestCase {

  protected function setUp(): void {
    // Compteurs de débit stockés sur disque (var/cache/test) : on repart de zéro.
    self::bootKernel();
    $pool = self::getContainer()->get('cache.rate_limiter');
    self::assertInstanceOf(CacheItemPoolInterface::class, $pool);
    $pool->clear();
    self::ensureKernelShutdown();
  }

  /** @param array<string, mixed>|string $body */
  private static function post(KernelBrowser $client, string $uri, array|string $body, string $ip = '203.0.113.10'): int {
    $client->request('POST', $uri, server: ['CONTENT_TYPE' => 'application/json', 'REMOTE_ADDR' => $ip], content: is_string($body) ? $body : json_encode($body, JSON_THROW_ON_ERROR));
    return $client->getResponse()->getStatusCode();
  }

  /** @return array<mixed> */
  private static function json(KernelBrowser $client): array {
    $data = json_decode((string) $client->getResponse()->getContent(), true);
    self::assertIsArray($data);
    return $data;
  }

  private function stubActivation(KernelBrowser $client, int $expectedResends): void {
    $activation = $this->createMock(AccountActivationService::class);
    $activation->expects(self::exactly($expectedResends))->method('resend')->willReturn(true);
    $client->getContainer()->set(AccountActivationService::class, $activation);
  }

  public function testRegisterRefusesAnUpdate(): void {
    $client = self::createClient();

    self::assertSame(400, self::post($client, '/api/user/register', ['id' => 5, 'email' => 'x@example.test']));
    self::assertSame('Cette route sert uniquement à créer un compte.', self::json($client)['error']);
  }

  public function testRegisterRefusesAnInvalidBody(): void {
    $client = self::createClient();

    self::assertSame(400, self::post($client, '/api/user/register', 'pas du json'));
  }

  public function testResendGivesTheSameAnswerForAnInvalidAddress(): void {
    $client = self::createClient();
    $this->stubActivation($client, 0);

    self::assertSame(200, self::post($client, '/api/user/resend-verification', ['email' => 'pas-une-adresse']));
    self::assertSame(RegistrationController::GENERIC_RESEND_MESSAGE, self::json($client)['message']);
  }

  public function testResendIsLimitedPerAddress(): void {
    $client = self::createClient();
    $client->disableReboot();
    $this->stubActivation($client, 3);

    // 3 demandes / heure par adresse, quelle que soit l'IP (et la casse).
    foreach (['203.0.113.1', '203.0.113.2', '203.0.113.3'] as $ip) {
      self::assertSame(200, self::post($client, '/api/user/resend-verification', ['email' => 'Membre@example.test'], $ip));
      self::assertSame(RegistrationController::GENERIC_RESEND_MESSAGE, self::json($client)['message']);
    }
    self::assertSame(429, self::post($client, '/api/user/resend-verification', ['email' => 'membre@example.test'], '203.0.113.4'));
    self::assertSame(RegistrationController::TOO_MANY_REQUESTS_MESSAGE, self::json($client)['error']);
  }

  public function testResendIsLimitedPerIp(): void {
    $client = self::createClient();
    $client->disableReboot();
    $this->stubActivation($client, 5);

    for ($i = 1; $i <= 5; $i++) {
      self::assertSame(200, self::post($client, '/api/user/resend-verification', ['email' => "membre{$i}@example.test"]));
    }
    self::assertSame(429, self::post($client, '/api/user/resend-verification', ['email' => 'membre6@example.test']));
  }

  public function testVerifyLinkWithoutParametersRedirectsToTheFrontendError(): void {
    $client = self::createClient();
    $client->request('GET', '/api/verify/email');

    self::assertResponseRedirects();
    self::assertStringEndsWith('/app/verification?status=error&code=invalid_params', (string) $client->getResponse()->headers->get('Location'));
  }
}
