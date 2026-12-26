<?php

declare(strict_types=1);

namespace App\Tests\Unit\Settings;

use App\Entity\SettingsApp;
use App\Repository\SettingsAppRepository;
use App\Service\Settings\InstanceSettingsProvider;
use PHPUnit\Framework\TestCase;

/**
 * Lecture des réglages de l'instance et valeurs par défaut.
 */
final class InstanceSettingsProviderTest extends TestCase {

  private static function provider(?SettingsApp $current, string $default = 'xaf'): InstanceSettingsProvider {
    $repository = self::createStub(SettingsAppRepository::class);
    $repository->method('findCurrent')->willReturn($current);
    return new InstanceSettingsProvider($repository, $default);
  }

  public function testStoredCurrencyWins(): void {
    $settings = (new SettingsApp())->setCurrency(' eur ');
    self::assertSame('EUR', self::provider($settings)->getCurrency());
  }

  public function testDefaultWhenThereIsNoSettingsRow(): void {
    self::assertSame('XAF', self::provider(null)->getCurrency());
  }

  public function testDefaultWhenTheStoredValueIsEmptyOrInvalid(): void {
    self::assertSame('XAF', self::provider(new SettingsApp())->getCurrency());
    self::assertSame('XAF', self::provider((new SettingsApp())->setCurrency('EURO'))->getCurrency());
  }

  public function testNewSettingsRowIsActive(): void {
    self::assertTrue((new SettingsApp())->getStatus());
  }
}
