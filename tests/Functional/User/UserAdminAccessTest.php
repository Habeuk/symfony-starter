<?php

declare(strict_types=1);

namespace App\Tests\Functional\User;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * L'API d'administration des comptes exige d'être authentifié.
 */
final class UserAdminAccessTest extends WebTestCase {

  public function testAnonymousRequestsAreRejected(): void {
    $client = self::createClient();

    $client->request('GET', '/api/admin/users');
    self::assertResponseStatusCodeSame(401);

    $client->request('POST', '/api/admin/users/2/suspend', server: ['CONTENT_TYPE' => 'application/json'], content: '{"reason":"Spam"}');
    self::assertResponseStatusCodeSame(401);
  }
}
