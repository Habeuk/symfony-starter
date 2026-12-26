<?php

declare(strict_types=1);

namespace App\Tests\Integration\User;

use App\Controller\Api\Admin\UserAdminController;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Tests\Support\EntityIdTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Liste d'administration des comptes : requête Doctrine et données renvoyées.
 * La base n'est pas interrogée.
 */
final class UserAdminQueryTest extends KernelTestCase {
  use EntityIdTrait;

  private static function repository(): UserRepository {
    self::bootKernel();
    $repository = self::getContainer()->get(UserRepository::class);
    self::assertInstanceOf(UserRepository::class, $repository);
    return $repository;
  }

  public function testSearchAndSuspendedFilter(): void {
    $qb = self::repository()->createAdminPageQueryBuilder('  Dia%llo ', true);
    $sql = $qb->getQuery()->getSQL();
    self::assertIsString($sql);

    // UNACCENT_LOWER : insensible à la casse et aux accents.
    self::assertStringContainsString('TRANSLATE(LOWER(', $sql);
    self::assertStringContainsString('suspended_at IS NOT NULL', $sql);
    self::assertMatchesRegularExpression('/ORDER BY \w+\.created_at DESC, \w+\.id DESC/', $sql);
    // Les jokers saisis sont neutralisés.
    self::assertSame('%dia\%llo%', $qb->getParameter('acc_search')?->getValue());
  }

  public function testAccentedSearchIsNormalized(): void {
    $qb = self::repository()->createAdminPageQueryBuilder('Hélène', false);

    self::assertSame('%helene%', $qb->getParameter('acc_search')?->getValue());
  }

  public function testWithoutFilters(): void {
    $sql = self::repository()->createAdminPageQueryBuilder(null, false)->getQuery()->getSQL();
    self::assertIsString($sql);

    self::assertStringNotContainsString('WHERE', $sql);
  }

  public function testPresentedAccount(): void {
    $admin = new User();
    $admin->firstName = 'Awa';
    $admin->lastName = 'Diallo';
    $account = self::withId(new User(), 7);
    $account->setEmail('membre@example.test');
    $account->suspend($admin, 'Spam', new \DateTimeImmutable('+1 day'));

    $data = UserAdminController::present($account);

    self::assertSame(7, $data['id']);
    self::assertSame('membre@example.test', $data['email']);
    self::assertIsArray($data['suspension']);
    self::assertTrue($data['suspension']['active']);
    self::assertSame('Spam', $data['suspension']['reason']);
    self::assertSame('Awa Diallo', $data['suspension']['by']);
    self::assertArrayNotHasKey('password', $data);
  }
}
