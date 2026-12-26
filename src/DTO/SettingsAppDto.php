<?php
declare(strict_types = 1);
namespace App\DTO;

use App\Entity\SettingsApp;
use Habeuk\HbkSymfony\Attribute\ColumnLabel;
use Habeuk\HbkSymfony\DTO\BaseDto;
use Habeuk\HbkSymfony\Enum\ColumnType;
use Symfony\Component\ObjectMapper\Attribute\Map;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO de SettingsApp.
 */
#[Map(target: SettingsApp::class)]
class SettingsAppDto extends BaseDto {

  #[ColumnLabel('Devise (code ISO 4217)', order: 3)]
  #[Assert\NotBlank(message: 'La devise est obligatoire.', groups: [self::CREATE, self::EDIT, self::ADMIN])]
  #[Assert\Regex(pattern: '/^[A-Z]{3}$/', message: 'La devise doit être un code ISO de 3 lettres majuscules (ex. XAF, EUR).', groups: [self::CREATE, self::EDIT, self::ADMIN])]
  #[Groups([self::VIEW, self::LIST, self::CREATE, self::EDIT, self::ADMIN, self::REFERENCE])]
  public ?string $currency = null;

  #[ColumnLabel('Actif', type: ColumnType::BOOLEAN, order: 2)]
  #[Groups([self::VIEW, self::LIST, self::CREATE, self::EDIT, self::ADMIN])]
  public bool $status = true;
}
