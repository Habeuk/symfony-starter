<?php

declare(strict_types=1);

namespace App\Tests\Unit\User;

use App\Security\RequestRateLimiter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

/**
 * Plusieurs limites (IP, e-mail) appliquées à une même requête.
 */
final class RequestRateLimiterTest extends TestCase {

  private static function factory(string $id, int $limit): RateLimiterFactory {
    return new RateLimiterFactory(['id' => $id, 'policy' => 'fixed_window', 'limit' => $limit, 'interval' => '1 hour'], new InMemoryStorage());
  }

  public function testLimitIsExceededAfterTheAllowedNumberOfCalls(): void {
    $ip = self::factory('ip', 2);

    self::assertFalse(RequestRateLimiter::exceeded([[$ip, '10.0.0.1']]));
    self::assertFalse(RequestRateLimiter::exceeded([[$ip, '10.0.0.1']]));
    self::assertTrue(RequestRateLimiter::exceeded([[$ip, '10.0.0.1']]));
    // Une autre clé a son propre compteur.
    self::assertFalse(RequestRateLimiter::exceeded([[$ip, '10.0.0.2']]));
  }

  public function testAnyExceededLimitBlocksTheRequest(): void {
    $ip = self::factory('ip', 10);
    $email = self::factory('email', 1);

    self::assertFalse(RequestRateLimiter::exceeded([[$ip, '10.0.0.1'], [$email, 'a@example.test']]));
    // Même adresse depuis une autre IP : la limite par e-mail s'applique.
    self::assertTrue(RequestRateLimiter::exceeded([[$ip, '10.0.0.9'], [$email, 'a@example.test']]));
  }

  public function testEmailKeysIgnoreCaseAndSurroundingSpaces(): void {
    $email = self::factory('email', 1);

    self::assertFalse(RequestRateLimiter::exceeded([[$email, 'Jean@Example.test']]));
    self::assertTrue(RequestRateLimiter::exceeded([[$email, '  jean@example.TEST ']]));
  }
}
