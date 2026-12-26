<?php
declare(strict_types = 1);
namespace App\Service\Settings;

use App\Repository\SettingsAppRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Lecture des réglages de l'instance (SettingsApp), avec valeurs par défaut.
 *
 * Valeur par défaut d'un réglage : paramètre app.default_<réglage>
 * (config/services.yaml), utilisé si la ligne n'existe pas ou si le champ est vide.
 */
class InstanceSettingsProvider {

  public function __construct(private readonly SettingsAppRepository $settingsAppRepository,
    #[Autowire(param: 'app.default_currency')] private readonly string $defaultCurrency) {}

  /**
   * Devise de l'instance (code ISO 4217, majuscules).
   */
  public function getCurrency(): string {
    $currency = strtoupper(trim($this->settingsAppRepository->findCurrent()?->getCurrency() ?? ''));
    return preg_match('/^[A-Z]{3}$/', $currency) === 1 ? $currency : $this->getDefaultCurrency();
  }

  public function getDefaultCurrency(): string {
    return strtoupper(trim($this->defaultCurrency));
  }
}
