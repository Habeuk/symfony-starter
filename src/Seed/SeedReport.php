<?php

declare(strict_types=1);

namespace App\Seed;

/**
 * Bilan d'un amorçage : éléments créés, ignorés et erreurs.
 *
 * Partagé par les seeders pour qu'une commande d'initialisation globale
 * puisse agréger les résultats.
 */
final class SeedReport {

  /** @var list<string> */
  private array $created = [];

  /** @var list<string> */
  private array $skipped = [];

  /** @var list<string> */
  private array $errors = [];

  public function __construct(
    public readonly string $name,
    public readonly bool $dryRun = false,
  ) {}

  public function addCreated(string $label): void {
    $this->created[] = $label;
  }

  public function addSkipped(string $label): void {
    $this->skipped[] = $label;
  }

  public function addError(string $message): void {
    $this->errors[] = $message;
  }

  /** @return list<string> */
  public function getCreated(): array {
    return $this->created;
  }

  /** @return list<string> */
  public function getSkipped(): array {
    return $this->skipped;
  }

  /** @return list<string> */
  public function getErrors(): array {
    return $this->errors;
  }

  public function hasErrors(): bool {
    return $this->errors !== [];
  }

}
