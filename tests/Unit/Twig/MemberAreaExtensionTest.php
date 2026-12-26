<?php

declare(strict_types=1);

namespace App\Tests\Unit\Twig;

use App\Twig\MemberAreaExtension;
use PHPUnit\Framework\TestCase;

/**
 * Liens des pages Twig vers l'espace membre (fonction Twig member_url).
 */
final class MemberAreaExtensionTest extends TestCase {

  public function testBuildsAbsoluteUrlWithoutDoubleSlash(): void {
    $extension = new MemberAreaExtension('https://exemple.test/');
    self::assertSame('https://exemple.test/login', $extension->memberUrl('/login'));
    self::assertSame('https://exemple.test/account', $extension->memberUrl('account'));
    self::assertSame('https://exemple.test/', $extension->memberUrl());
  }

  public function testEncodesQueryAndSkipsEmptyValues(): void {
    $extension = new MemberAreaExtension('https://exemple.test');
    self::assertSame(
      'https://exemple.test/login?redirect=https%3A%2F%2Fsite.test%2Fpage%3Fa%3D1',
      $extension->memberUrl('/login', ['redirect' => 'https://site.test/page?a=1', 'empty' => '', 'none' => null])
    );
    self::assertSame('https://exemple.test/register', $extension->memberUrl('/register', ['ref' => null]));
  }
}
