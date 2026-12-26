<?php
declare(strict_types = 1);
namespace App\Entity;

use App\DTO\SettingsAppDto;
use App\Enum\ScopeEnum;
use App\Repository\SettingsAppRepository;
use Doctrine\ORM\Mapping as ORM;
use Habeuk\HbkSymfony\Attribute\MenuFrontendConfig;
use Habeuk\HbkSymfony\Enum\PermissionEnum;
use Habeuk\HbkSymfony\Shared\Doctrine\AbstractBaseEntity;
use Habeuk\HbkSymfony\Shared\Doctrine\Traits\StatusTrait;
use Habeuk\HbkSymfony\Shared\Doctrine\Traits\TimestampableTrait;
use Habeuk\HbkSymfony\Shared\Doctrine\Traits\UuidTrait;
use Symfony\Component\ObjectMapper\Attribute\Map;

/**
 * Réglages de l'instance (une seule ligne, créée par app:seed:settings).
 *
 * Lus dans le code par App\Service\Settings\InstanceSettingsProvider, qui
 * applique les valeurs par défaut (paramètres app.default_*) si un réglage
 * est vide ou si la ligne n'existe pas. Pour un nouveau réglage : un champ ici,
 * dans le DTO et le formulaire, et un accesseur dans le fournisseur.
 *
 * Menu en consultation et modification seulement : ni création ni suppression.
 */
#[Map(target: SettingsAppDto::class)]
#[ORM\Entity(repositoryClass: SettingsAppRepository::class)]
#[ORM\Table(name: 'settings_app')]
#[MenuFrontendConfig(enabled: true, label: 'Paramètres de l\'application', entity: 'SettingsApp', icon: 'pi pi-cog', order: 90, permissions: [
  PermissionEnum::VIEW,
  PermissionEnum::EDIT
], scope: ScopeEnum::GLOBAL, requireOwnership: false, roles: [
  'ROLE_ADMIN',
  'ROLE_SUPER_ADMIN'
])]
#[ORM\HasLifecycleCallbacks]
class SettingsApp extends AbstractBaseEntity {

  use TimestampableTrait;
  use StatusTrait;
  use UuidTrait;

  /**
   * Code ISO 4217 de la devise de l'instance (ex. XAF, EUR).
   */
  #[ORM\Column(length: 3)]
  private string $currency = '';

  public function __construct() {
    $now = new \DateTimeImmutable();
    $this->createdAt = $now;
    $this->updatedAt = $now;
    // StatusTrait met false par défaut : la ligne de réglages est active.
    $this->activate();
  }

  public function getTitle(): string {
    return 'Paramètres de l\'application';
  }

  public function getCurrency(): string {
    return $this->currency;
  }

  public function setCurrency(string $currency): static {
    $this->currency = strtoupper(trim($currency));
    return $this;
  }
}
