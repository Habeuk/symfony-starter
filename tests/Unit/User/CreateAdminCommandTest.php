<?php

declare(strict_types=1);

namespace App\Tests\Unit\User;

use App\Command\CreateAdminCommand;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Création d'un super-administrateur en ligne de commande.
 */
final class CreateAdminCommandTest extends TestCase {

  /** @var list<object> */
  private array $persisted = [];

  private function tester(?User $existing = null): CommandTester {
    $this->persisted = [];
    $em = self::createStub(EntityManagerInterface::class);
    $em->method('persist')->willReturnCallback(function (object $o): void {
      $this->persisted[] = $o;
    });
    $repository = self::createStub(UserRepository::class);
    $repository->method('findOneBy')->willReturn($existing);
    $hasher = self::createStub(UserPasswordHasherInterface::class);
    $hasher->method('hashPassword')->willReturnCallback(static fn (User $u, string $p): string => 'hash:' . $p);
    return new CommandTester(new CreateAdminCommand($em, $repository, $hasher));
  }

  public function testInteractiveCreation(): void {
    $tester = $this->tester();
    $tester->setInputs(['admin@example.test', 'Awa', 'Diallo', 'motdepasse1', 'motdepasse1']);

    self::assertSame(Command::SUCCESS, $tester->execute([]));
    self::assertCount(1, $this->persisted);
    $admin = $this->persisted[0];
    self::assertInstanceOf(User::class, $admin);
    self::assertSame('admin@example.test', $admin->getEmail());
    self::assertSame('Awa Diallo', $admin->getTitle());
    self::assertTrue($admin->isSuperAdmin());
    self::assertTrue($admin->isVerified());
    self::assertSame('hash:motdepasse1', $admin->getPassword());
  }

  public function testOptionsSkipTheQuestionsButNotThePassword(): void {
    $tester = $this->tester();
    $tester->setInputs(['motdepasse1', 'motdepasse1']);

    self::assertSame(Command::SUCCESS, $tester->execute(['--email' => 'admin@example.test', '--first-name' => 'Awa', '--last-name' => 'Diallo']));
    self::assertCount(1, $this->persisted);
  }

  public function testExistingAddressIsRefused(): void {
    $tester = $this->tester(new User());

    self::assertSame(Command::INVALID, $tester->execute(['--email' => 'admin@example.test']));
    self::assertStringContainsString('Un compte existe déjà', $tester->getDisplay());
    self::assertSame([], $this->persisted);
  }

  public function testMismatchedPasswordsAreRefused(): void {
    $tester = $this->tester();
    $tester->setInputs(['motdepasse1', 'autrechose1']);

    self::assertSame(Command::INVALID, $tester->execute(['--email' => 'admin@example.test', '--first-name' => 'Awa', '--last-name' => 'Diallo']));
    self::assertSame([], $this->persisted);
  }

  public function testNonInteractiveModeIsRefused(): void {
    $tester = $this->tester();

    self::assertSame(Command::INVALID, $tester->execute(['--email' => 'admin@example.test'], ['interactive' => false]));
    self::assertSame([], $this->persisted);
  }

  public function testPasswordRules(): void {
    self::assertSame('12345678', CreateAdminCommand::validatePassword('12345678'));
    $this->expectException(\InvalidArgumentException::class);
    CreateAdminCommand::validatePassword('1234567');
  }
}
