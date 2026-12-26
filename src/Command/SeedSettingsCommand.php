<?php
declare(strict_types = 1);
namespace App\Command;

use App\Seed\SeedReportPrinter;
use App\Seed\SettingsSeeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Crée la ligne de réglages de l'instance (data/seed/settings.yaml).
 * Sans effet si des réglages existent déjà.
 */
#[AsCommand(name: 'app:seed:settings', description: 'Crée la ligne de réglages de l\'instance')]
final class SeedSettingsCommand extends Command {

  public function __construct(private readonly SettingsSeeder $settingsSeeder) {
    parent::__construct();
  }

  protected function configure(): void {
    $this->addOption('file', null, InputOption::VALUE_REQUIRED, 'Fichier YAML à importer (défaut : data/seed/' . SettingsSeeder::DEFAULT_FILE . ')')
      ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Affiche ce qui serait créé sans rien écrire');
  }

  protected function execute(InputInterface $input, OutputInterface $output): int {
    $file = $input->getOption('file');
    $report = $this->settingsSeeder->seed(is_string($file) ? $file : null, $input->getOption('dry-run') === true);
    return SeedReportPrinter::print(new SymfonyStyle($input, $output), $report);
  }
}
