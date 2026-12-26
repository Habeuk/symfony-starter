<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tooling;

use PHPUnit\Framework\TestCase;

/**
 * bin/generate-entity.php : les cinq fichiers générés sont du PHP valide et
 * suivent les conventions (UuidTrait par défaut, statut actif, filtre).
 * Génération dans un dossier temporaire (GENERATE_ENTITY_ROOT).
 */
final class GenerateEntityScriptTest extends TestCase {

  private string $root = '';

  protected function setUp(): void {
    $this->root = sys_get_temp_dir() . '/generate-entity-' . bin2hex(random_bytes(4));
    mkdir($this->root);
  }

  protected function tearDown(): void {
    $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) {
      $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($this->root);
  }

  /**
   * @param array<string, mixed> $spec
   * @return array{int, string}
   */
  private function generate(array $spec): array {
    $specFile = $this->root . '/spec.json';
    file_put_contents($specFile, json_encode($spec, JSON_THROW_ON_ERROR));
    $script = dirname(__DIR__, 3) . '/bin/generate-entity.php';
    exec(sprintf('GENERATE_ENTITY_ROOT=%s %s %s %s 2>&1', escapeshellarg($this->root), escapeshellarg(PHP_BINARY), escapeshellarg($script), escapeshellarg($specFile)), $output, $code);
    return [$code, implode("\n", $output)];
  }

  private static function lint(string $file): void {
    exec(sprintf('%s -l %s 2>&1', escapeshellarg(PHP_BINARY), escapeshellarg($file)), $output, $code);
    self::assertSame(0, $code, implode("\n", $output));
  }

  public function testGeneratesValidFilesFollowingConventions(): void {
    [$code, $output] = $this->generate([
      'entity' => 'Article',
      'description' => 'Article du blog.',
      'menu' => ['label' => 'Articles', 'icon' => 'pi pi-book', 'order' => 20],
      'fields' => [
        ['name' => 'name', 'type' => 'string', 'label' => 'Titre', 'required' => true, 'length' => 150, 'reference' => true, 'sortable' => true],
        ['name' => 'body', 'type' => 'text', 'label' => 'Contenu'],
        ['name' => 'position', 'type' => 'int', 'label' => 'Position', 'min' => 0, 'max' => 100],
        ['name' => 'featured', 'type' => 'bool', 'label' => 'À la une'],
        ['name' => 'author', 'type' => 'entity', 'target' => 'User', 'label' => 'Auteur', 'inversedBy' => 'articles', 'display_fields' => ['email']],
      ],
      'unique' => [['fields' => ['name'], 'message' => 'Ce titre existe déjà.']],
    ]);

    self::assertSame(0, $code, $output);
    self::assertStringContainsString('Rappel : Ajouter la collection inverse User::articles', $output);
    $files = [
      'src/Entity/Article.php', 'src/DTO/ArticleDto.php', 'src/Form/Type/ArticleFormType.php',
      'src/Repository/ArticleRepository.php', 'src/Security/QueryFilter/Entity/ArticleVisibilityFilter.php',
    ];
    foreach ($files as $file) {
      self::assertFileExists($this->root . '/' . $file);
      self::lint($this->root . '/' . $file);
    }
    $entity = (string) file_get_contents($this->root . '/src/Entity/Article.php');
    self::assertStringContainsString('use UuidTrait;', $entity);
    self::assertStringContainsString("#[ORM\\Table(name: 'article')]", $entity);
    self::assertStringContainsString("UNIQ_ARTICLE_NAME", $entity);
    self::assertStringContainsString('$this->activate();', $entity);
    self::assertStringContainsString('public function getTitle(): string', $entity);
  }

  public function testUuidCanBeDisabledAndExistingFilesAreNeverOverwritten(): void {
    $spec = ['entity' => 'Journal', 'uuid' => false, 'fields' => [['name' => 'label', 'type' => 'string']]];

    self::assertSame(0, $this->generate($spec)[0]);
    self::assertStringNotContainsString('UuidTrait', (string) file_get_contents($this->root . '/src/Entity/Journal.php'));

    [$code, $output] = $this->generate($spec);
    self::assertSame(1, $code);
    self::assertStringContainsString('Le fichier existe déjà', $output);
  }

  public function testInvalidSpecIsRefused(): void {
    [$code, $output] = $this->generate(['entity' => 'article']);

    self::assertSame(1, $code);
    self::assertStringContainsString('Champ "entity" invalide.', $output);
  }
}
