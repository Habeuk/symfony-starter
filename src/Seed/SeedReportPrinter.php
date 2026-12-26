<?php
declare(strict_types = 1);
namespace App\Seed;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Affiche le bilan d'un amorçage dans une commande et renvoie son code de sortie.
 */
final class SeedReportPrinter {

  public static function print(SymfonyStyle $io, SeedReport $report): int {
    $io->title($report->name . ($report->dryRun ? ' (simulation)' : ''));

    if ($report->hasErrors()) {
      $io->error('Aucune donnée écrite, corrigez les erreurs suivantes :');
      $io->listing($report->getErrors());
      return Command::FAILURE;
    }
    if ($report->getCreated() !== []) {
      $io->section($report->dryRun ? 'Seraient créés' : 'Créés');
      $io->listing($report->getCreated());
    }
    if ($report->getSkipped() !== []) {
      $io->section('Ignorés');
      $io->listing($report->getSkipped());
    }
    $io->success(sprintf('%d %s, %d ignoré(s).', count($report->getCreated()), $report->dryRun ? 'à créer' : 'créé(s)', count($report->getSkipped())));
    return Command::SUCCESS;
  }
}
