<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\AuditLogRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Efface les adresses IP du journal d'activité au-delà de 12 mois (RGPD).
 * Les lignes sont conservées. À planifier (cron quotidien).
 */
#[AsCommand(name: 'app:audit-log:anonymize-ip', description: 'Efface les adresses IP du journal d\'activité plus anciennes que 12 mois.')]
final class AnonymizeAuditLogIpCommand extends Command {

  public const RETENTION_MONTHS = 12;

  public function __construct(private readonly AuditLogRepository $auditLogRepository) {
    parent::__construct();
  }

  protected function configure(): void {
    $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Affiche la date limite sans rien modifier.');
  }

  protected function execute(InputInterface $input, OutputInterface $output): int {
    $io = new SymfonyStyle($input, $output);
    $before = self::cutoff(new \DateTimeImmutable());
    if ($input->getOption('dry-run') === true) {
      $io->note(sprintf('Les adresses IP antérieures au %s seraient effacées.', $before->format('d/m/Y H:i')));
      return Command::SUCCESS;
    }
    $count = $this->auditLogRepository->anonymizeIpBefore($before);
    $io->success(sprintf('%d adresse(s) IP effacée(s) (antérieures au %s).', $count, $before->format('d/m/Y')));
    return Command::SUCCESS;
  }

  public static function cutoff(\DateTimeImmutable $now): \DateTimeImmutable {
    return $now->modify(sprintf('-%d months', self::RETENTION_MONTHS));
  }
}
