<?php
declare(strict_types = 1);
namespace App\Command;

use App\Seed\SeedReportPrinter;
use App\Seed\UserSeeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Crée les comptes de test (data/seed/users.yaml), hors production.
 *
 * Les mots de passe sont écrits dans le YAML : ces comptes sont jetables et
 * doivent être supprimés avant la mise en production.
 */
#[AsCommand(name: 'app:seed:users', description: 'Crée les comptes de test (hors production)')]
final class SeedUsersCommand extends Command {

  public function __construct(private readonly UserSeeder $userSeeder) {
    parent::__construct();
  }

  protected function configure(): void {
    $this->addOption('file', null, InputOption::VALUE_REQUIRED, 'Fichier YAML à importer (défaut : data/seed/' . UserSeeder::DEFAULT_FILE . ')')
      ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Affiche ce qui serait créé sans rien écrire');
  }

  protected function execute(InputInterface $input, OutputInterface $output): int {
    $file = $input->getOption('file');
    $report = $this->userSeeder->seed(is_string($file) ? $file : null, $input->getOption('dry-run') === true);
    return SeedReportPrinter::print(new SymfonyStyle($input, $output), $report);
  }
}
