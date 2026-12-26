<?php

declare(strict_types=1);

namespace App\Controller\Api\Traits;

use Symfony\Component\HttpFoundation\Request;

/**
 * Lecture typée des paramètres de requête et des champs d'un corps JSON
 * pour les contrôleurs API applicatifs.
 *
 * Toute valeur invalide lève une \InvalidArgumentException (HTTP 422 via
 * ApiJsonTrait::exceptionResponse()).
 */
trait ApiRequestTrait {

  protected function queryPositiveInt(Request $request, string $name, int $default): int {
    $value = $request->query->getString($name);
    if ($value === '') {
      return $default;
    }
    if (!ctype_digit($value) || (int) $value < 1) {
      throw new \InvalidArgumentException(sprintf('Le paramètre "%s" doit être un entier positif.', $name));
    }
    return (int) $value;
  }

  protected function queryLimit(Request $request, int $default, int $max = 50): int {
    $limit = $this->queryPositiveInt($request, 'limit', $default);
    if ($limit > $max) {
      throw new \InvalidArgumentException(sprintf('La limite doit être comprise entre 1 et %d.', $max));
    }
    return $limit;
  }

  /**
   * @template T of \BackedEnum
   * @param class-string<T> $enumClass
   * @return T|null
   */
  protected function queryEnum(Request $request, string $name, string $enumClass): ?\BackedEnum {
    $value = $request->query->getString($name);
    if ($value === '' || $value === 'all') {
      return null;
    }
    $enum = $enumClass::tryFrom($value);
    if ($enum === null) {
      throw new \InvalidArgumentException(sprintf('Valeur invalide pour "%s".', $name));
    }
    return $enum;
  }

  /**
   * @param array<string, mixed> $body
   */
  protected function bodyString(array $body, string $name, bool $required = false, int $maxLength = 2000): ?string {
    $value = $body[$name] ?? null;
    if ($value === null || (is_string($value) && trim($value) === '')) {
      if ($required) {
        throw new \InvalidArgumentException(sprintf('Le champ "%s" est obligatoire.', $name));
      }
      return null;
    }
    if (!is_string($value)) {
      throw new \InvalidArgumentException(sprintf('Le champ "%s" doit être une chaîne.', $name));
    }
    $value = trim(strip_tags($value));
    if (mb_strlen($value) > $maxLength) {
      throw new \InvalidArgumentException(sprintf('Le champ "%s" ne doit pas dépasser %d caractères.', $name, $maxLength));
    }
    return $value;
  }

  /**
   * @param array<string, mixed> $body
   */
  protected function bodyFloat(array $body, string $name, bool $required = false): ?float {
    $value = $body[$name] ?? null;
    if ($value === null || $value === '') {
      if ($required) {
        throw new \InvalidArgumentException(sprintf('Le champ "%s" est obligatoire.', $name));
      }
      return null;
    }
    if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
      throw new \InvalidArgumentException(sprintf('Le champ "%s" doit être un nombre.', $name));
    }
    return (float) $value;
  }

  /**
   * @param array<string, mixed> $body
   */
  protected function bodyBool(array $body, string $name, bool $default = false): bool {
    $value = $body[$name] ?? $default;
    if (!is_bool($value)) {
      throw new \InvalidArgumentException(sprintf('Le champ "%s" doit être un booléen.', $name));
    }
    return $value;
  }

  /**
   * @param array<string, mixed> $body
   */
  protected function bodyDate(array $body, string $name, bool $required = false): ?\DateTimeImmutable {
    $value = $body[$name] ?? null;
    if ($value === null || $value === '') {
      if ($required) {
        throw new \InvalidArgumentException(sprintf('Le champ "%s" est obligatoire.', $name));
      }
      return null;
    }
    if (!is_string($value)) {
      throw new \InvalidArgumentException(sprintf('Le champ "%s" doit être une date.', $name));
    }
    try {
      return new \DateTimeImmutable($value);
    }
    catch (\Exception) {
      throw new \InvalidArgumentException(sprintf('Le champ "%s" doit être une date valide (ISO 8601).', $name));
    }
  }

  /**
   * @template T of \BackedEnum
   * @param array<string, mixed> $body
   * @param class-string<T> $enumClass
   * @return T|null
   */
  protected function bodyEnum(array $body, string $name, string $enumClass, bool $required = false): ?\BackedEnum {
    $value = $body[$name] ?? null;
    if ($value === null || $value === '') {
      if ($required) {
        throw new \InvalidArgumentException(sprintf('Le champ "%s" est obligatoire.', $name));
      }
      return null;
    }
    $enum = is_string($value) ? $enumClass::tryFrom($value) : null;
    if ($enum === null) {
      throw new \InvalidArgumentException(sprintf('Valeur invalide pour "%s".', $name));
    }
    return $enum;
  }

}
