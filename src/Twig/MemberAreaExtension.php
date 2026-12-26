<?php

declare(strict_types=1);

namespace App\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Attribute\AsTwigFunction;

/**
 * Liens des pages Twig (site public) vers l'espace membre, application front
 * servie sous `frontend_url` (variable FRONTEND_URL).
 *
 * Exemple : <a href="{{ member_url('/app/login', {redirect: app.request.uri}) }}">Connexion</a>
 */
final class MemberAreaExtension {

  public function __construct(
    #[Autowire(param: 'frontend_url')] private readonly string $frontendUrl
  ) {}

  /**
   * URL absolue d'une page de l'espace membre.
   *
   * @param array<string, scalar|null> $query paramètres (les valeurs nulles ou vides sont ignorées)
   */
  #[AsTwigFunction('member_url')]
  public function memberUrl(string $path = '/', array $query = []): string {
    $query = array_filter($query, static fn (mixed $v): bool => $v !== null && $v !== '');
    $url = rtrim($this->frontendUrl, '/') . '/' . ltrim($path, '/');
    return $query === [] ? $url : $url . '?' . http_build_query($query);
  }
}
