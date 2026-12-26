<?php
declare(strict_types = 1);
namespace App\Security;

use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Applique plusieurs limiteurs à une même requête (par IP, par e-mail…).
 *
 * Chaque limite est une paire [fabrique, clé] ; la première limite dépassée
 * arrête l'examen. Les adresses e-mail sont comparées en minuscules.
 */
final class RequestRateLimiter {

  /**
   * @param list<array{RateLimiterFactoryInterface, string}> $limits
   * @return bool true si l'une des limites est dépassée
   */
  public static function exceeded(array $limits): bool {
    foreach ($limits as [$factory, $key]) {
      if (! $factory->create(mb_strtolower(trim($key)))->consume(1)->isAccepted()) {
        return true;
      }
    }
    return false;
  }
}
