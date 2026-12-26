<?php

declare(strict_types=1);

namespace App\Tests\Unit\Seed;

use App\Entity\SettingsApp;
use App\Repository\SettingsAppRepository;
use App\Seed\SeedReportPrinter;
use App\Seed\SettingsSeeder;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Création de la ligne de réglages (app:seed:settings).
 */
final class SettingsSeederTest extends SeedTestCase {

  private const UUID = '75c1abd2-ecc3-4e89-88b0-0b80fb664827';

  private function seeder(?SettingsApp $existing = null): SettingsSeeder {
    $repository = self::createStub(SettingsAppRepository::class);
    $repository->method('findOneBy')->willReturn($existing);
    return new SettingsSeeder($this->entityManager(), $repository, dirname(__DIR__, 3) . '/data/seed', 'EUR');
  }

  public function testExampleFileCreatesTheSettings(): void {
    $report = $this->seeder()->seed();

    self::assertSame(['Réglages (devise XAF)'], $report->getCreated());
    self::assertCount(1, $this->persisted);
    self::assertInstanceOf(SettingsApp::class, $this->persisted[0]);
    self::assertSame('XAF', $this->persisted[0]->getCurrency());
  }

  public function testMissingCurrencyTakesTheDefault(): void {
    $report = $this->seeder()->seed($this->yaml("settings:\n  uuid: " . self::UUID . "\n"), true);

    self::assertSame(['Réglages (devise EUR)'], $report->getCreated());
    self::assertSame([], $this->persisted);
  }

  public function testExistingSettingsAreKept(): void {
    $report = $this->seeder((new SettingsApp())->setCurrency('USD'))->seed();

    self::assertSame(['Réglages déjà présents (devise USD)'], $report->getSkipped());
    self::assertSame([], $this->persisted);
  }

  public function testInvalidValuesAreRefused(): void {
    $report = $this->seeder()->seed($this->yaml("settings:\n  uuid: abc\n  currency: EURO\n"));

    self::assertCount(2, $report->getErrors());
    self::assertSame([], $this->persisted);
  }

  public function testReportPrinterExitCodes(): void {
    $output = new BufferedOutput();
    $io = new SymfonyStyle(new ArrayInput([]), $output);

    self::assertSame(Command::SUCCESS, SeedReportPrinter::print($io, $this->seeder()->seed(null, true)));
    self::assertStringContainsString('Seraient créés', $output->fetch());
    self::assertSame(Command::FAILURE, SeedReportPrinter::print($io, $this->seeder()->seed('/nexiste/pas.yaml')));
    self::assertStringContainsString('Aucune donnée écrite', $output->fetch());
  }
}
