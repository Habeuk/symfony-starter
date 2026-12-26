<?php

declare(strict_types=1);

namespace App\Tests\Unit\Seed;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Seed\UserSeeder;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Import des comptes de test (app:seed:users).
 */
final class UserSeederTest extends SeedTestCase {

  private const UUID_A = '6f1c2a54-3b7e-4c1d-9a2f-0e8b7c6d5a41';
  private const UUID_B = '0b9e8d7c-6a5f-4e3d-8c2b-1a0f9e8d7c6b';

  private function seeder(string $environment = 'dev', ?User $existing = null): UserSeeder {
    $repository = self::createStub(UserRepository::class);
    $repository->method('findOneBy')->willReturn($existing);
    $hasher = self::createStub(UserPasswordHasherInterface::class);
    $hasher->method('hashPassword')->willReturnCallback(static fn (User $u, string $p): string => 'hash:' . $p);
    $validator = self::createStub(ValidatorInterface::class);
    $validator->method('validate')->willReturn(new ConstraintViolationList());
    return new UserSeeder($this->entityManager(), $repository, $hasher, $validator, dirname(__DIR__, 3) . '/data/seed', $environment);
  }

  private function file(string $users): string {
    return $this->yaml("users:\n" . $users);
  }

  public function testExampleFileIsValid(): void {
    $report = $this->seeder()->seed(null, true);

    self::assertSame([], $report->getErrors());
    self::assertCount(3, $report->getCreated());
    self::assertSame([], $this->persisted, 'Simulation : rien n\'est écrit.');
  }

  public function testAccountsAreCreatedWithHashedPasswords(): void {
    $file = $this->file(sprintf(<<<'YAML'
      - uuid: %s
        email: " Modo@Example.test "
        password: "Motdepasse1"
        roles: [ROLE_MODERATOR]
      - uuid: %s
        email: inactif@example.test
        password: "Motdepasse2"
        verified: false
      YAML, self::UUID_A, self::UUID_B));

    $report = $this->seeder()->seed($file);

    self::assertSame(['modo@example.test · ROLE_MODERATOR', 'inactif@example.test · non activé'], $report->getCreated());
    self::assertCount(2, $this->persisted);
    $modo = $this->persisted[0];
    self::assertInstanceOf(User::class, $modo);
    self::assertSame('hash:Motdepasse1', $modo->getPassword());
    self::assertSame(['ROLE_MODERATOR', 'ROLE_USER'], $modo->getRoles());
    self::assertTrue($modo->isVerified());
    self::assertSame(self::UUID_A, $modo->getUuid()?->toRfc4122());
  }

  public function testExistingUuidIsSkipped(): void {
    $report = $this->seeder(existing: new User())->seed($this->file(sprintf("  - uuid: %s\n    email: a@example.test\n    password: Motdepasse1\n", self::UUID_A)));

    self::assertSame(['a@example.test (déjà présent)'], $report->getSkipped());
    self::assertSame([], $this->persisted);
  }

  /**
   * @return iterable<string, array{string, string}>
   */
  public static function invalidFiles(): iterable {
    yield 'uuid invalide' => ["  - uuid: abc\n    email: a@example.test\n    password: Motdepasse1\n", 'champ "uuid"'];
    yield 'mot de passe court' => [sprintf("  - uuid: %s\n    email: a@example.test\n    password: court\n", self::UUID_A), 'trop court'];
    yield 'rôle inconnu' => [sprintf("  - uuid: %s\n    email: a@example.test\n    password: Motdepasse1\n    roles: [ROLE_PIRATE]\n", self::UUID_A), 'ROLE_PIRATE'];
    yield 'e-mail en double' => [sprintf("  - uuid: %s\n    email: a@example.test\n    password: Motdepasse1\n  - uuid: %s\n    email: A@example.test\n    password: Motdepasse1\n", self::UUID_A, self::UUID_B), 'déjà utilisé'];
  }

  #[\PHPUnit\Framework\Attributes\DataProvider('invalidFiles')]
  public function testAnyErrorWritesNothing(string $users, string $expected): void {
    // Un compte valide en tête : il n'est pas écrit non plus (tout-ou-rien).
    $valid = "  - uuid: 3c2b1a09-8f7e-4d6c-9b5a-4f3e2d1c0b9a\n    email: valide@example.test\n    password: Motdepasse1\n";
    $report = $this->seeder()->seed($this->file($valid . $users));

    self::assertTrue($report->hasErrors());
    self::assertStringContainsString($expected, implode("\n", $report->getErrors()));
    self::assertSame([], $this->persisted);
  }

  public function testRefusedInProduction(): void {
    $report = $this->seeder('prod')->seed();

    self::assertSame(['Les comptes de test ne peuvent pas être créés en production.'], $report->getErrors());
  }
}
