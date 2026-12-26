<?php
declare(strict_types = 1);
namespace App\Seed;

use App\Entity\SettingsApp;
use App\Repository\SettingsAppRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Yaml\Yaml;

/**
 * Crée la ligne de réglages de l'instance décrite dans data/seed/settings.yaml.
 *
 * Ignoré si des réglages existent déjà en base, quel que soit leur UUID :
 * l'instance n'en a qu'un jeu, et les valeurs modifiées dans l'administration
 * sont conservées. Un réglage absent du fichier prend sa valeur par défaut
 * (paramètres app.default_*).
 */
final class SettingsSeeder {

  public const DEFAULT_FILE = 'settings.yaml';

  public function __construct(private readonly EntityManagerInterface $entityManager, private readonly SettingsAppRepository $settingsAppRepository,
    #[Autowire('%kernel.project_dir%/data/seed')] private readonly string $seedDir,
    #[Autowire(param: 'app.default_currency')] private readonly string $defaultCurrency) {}

  public function seed(?string $file = null, bool $dryRun = false): SeedReport {
    $report = new SeedReport('Réglages de l\'instance', $dryRun);
    $path = $file ?? $this->seedDir . '/' . self::DEFAULT_FILE;

    if (! is_file($path)) {
      $report->addError(sprintf('Fichier de données introuvable : %s', $path));
      return $report;
    }
    try {
      $data = Yaml::parseFile($path);
    }
    catch (\Throwable $e) {
      $report->addError(sprintf('YAML invalide (%s) : %s', $path, $e->getMessage()));
      return $report;
    }
    $entry = is_array($data) ? ($data['settings'] ?? null) : null;
    if (! is_array($entry)) {
      $report->addError(sprintf('Le fichier %s doit contenir une clé "settings".', $path));
      return $report;
    }

    $uuid = is_string($entry['uuid'] ?? null) ? trim($entry['uuid']) : '';
    if (! Uuid::isValid($uuid)) {
      $report->addError('settings : champ "uuid" manquant ou invalide.');
    }
    $currency = is_string($entry['currency'] ?? null) && trim($entry['currency']) !== '' ? $entry['currency'] : $this->defaultCurrency;
    $currency = strtoupper(trim($currency));
    if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
      $report->addError('settings : "currency" doit être un code ISO de 3 lettres (ex. XAF).');
    }
    if ($report->hasErrors()) {
      return $report;
    }

    $existing = $this->settingsAppRepository->findOneBy([]);
    if ($existing !== null) {
      $report->addSkipped(sprintf('Réglages déjà présents (devise %s)', $existing->getCurrency()));
      return $report;
    }

    $report->addCreated(sprintf('Réglages (devise %s)', $currency));
    if ($dryRun) {
      return $report;
    }

    $settings = new SettingsApp();
    $settings->setUuid(Uuid::fromString($uuid));
    $settings->setCurrency($currency);
    $this->entityManager->wrapInTransaction(function () use ($settings): void {
      $this->entityManager->persist($settings);
    });
    return $report;
  }
}
