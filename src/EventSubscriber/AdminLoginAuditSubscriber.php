<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Entity\User;
use App\Service\Audit\AdminLoginAuditor;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Connexion par mot de passe (`/api/login_check`) des administrateurs → journal d'activité.
 * Limité au pare-feu `login_api` : les requêtes JWT et le rafraîchissement du jeton,
 * qui déclenchent aussi LoginSuccessEvent sur `api`, ne sont pas des connexions.
 */
final class AdminLoginAuditSubscriber implements EventSubscriberInterface {

  public const FIREWALL = 'login_api';

  public function __construct(private readonly AdminLoginAuditor $auditor) {}

  public static function getSubscribedEvents(): array {
    return [
      LoginSuccessEvent::class => 'onSuccess',
      LoginFailureEvent::class => 'onFailure',
    ];
  }

  public function onSuccess(LoginSuccessEvent $event): void {
    if ($event->getFirewallName() !== self::FIREWALL) {
      return;
    }
    $user = $event->getUser();
    if ($user instanceof User) {
      $this->auditor->success($user, AdminLoginAuditor::METHOD_PASSWORD);
    }
  }

  public function onFailure(LoginFailureEvent $event): void {
    if ($event->getFirewallName() !== self::FIREWALL) {
      return;
    }
    $data = json_decode($event->getRequest()->getContent(), true);
    $email = is_array($data) && is_string($data['email'] ?? null) ? $data['email'] : null;
    $this->auditor->failure($email, AdminLoginAuditor::METHOD_PASSWORD, $event->getException()->getMessageKey());
  }
}
