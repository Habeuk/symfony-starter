<?php

declare(strict_types=1);

namespace App\Tests\Unit\Seed;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Outils communs aux tests des seeders : fichiers YAML temporaires et
 * gestionnaire d'entités qui note ce qui est persisté.
 */
abstract class SeedTestCase extends TestCase {

  /** @var list<object> */
  protected array $persisted = [];

  /** @var list<string> */
  private array $files = [];

  protected function tearDown(): void {
    foreach ($this->files as $file) {
      @unlink($file);
    }
    $this->files = [];
  }

  protected function yaml(string $content): string {
    $file = tempnam(sys_get_temp_dir(), 'seed');
    self::assertIsString($file);
    file_put_contents($file, $content);
    $this->files[] = $file;
    return $file;
  }

  protected function entityManager(): EntityManagerInterface {
    $this->persisted = [];
    $em = self::createStub(EntityManagerInterface::class);
    $em->method('persist')->willReturnCallback(function (object $o): void {
      $this->persisted[] = $o;
    });
    $em->method('wrapInTransaction')->willReturnCallback(static fn (callable $f): mixed => $f());
    return $em;
  }
}
