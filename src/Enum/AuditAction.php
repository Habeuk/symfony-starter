<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Actions sensibles inscrites au journal d'activité.
 * Liste fermée : filtre et libellés de l'écran « Journal d'activité ».
 *
 * Convention : valeur « famille.action » (la famille sert de filtre). Chaque projet
 * ajoute ici ses actions métier (validation d'un contenu, annulation d'une commande…).
 */
enum AuditAction: string {
  case ADMIN_LOGIN = 'auth.admin_login';
  case ADMIN_LOGIN_FAILED = 'auth.admin_login_failed';
  case USER_SUSPENDED = 'user.suspended';
  case USER_SUSPENSION_UPDATED = 'user.suspension_updated';
  case USER_REACTIVATED = 'user.reactivated';
  case USER_UPDATED_BY_ADMIN = 'user.updated_by_admin';
  case USER_DELETED_BY_ADMIN = 'user.deleted_by_admin';
  case SETTINGS_UPDATED = 'settings.updated';

  public function getLabel(): string {
    return match ($this) {
      self::ADMIN_LOGIN => 'Connexion administrateur',
      self::ADMIN_LOGIN_FAILED => 'Échec de connexion administrateur',
      self::USER_SUSPENDED => 'Compte suspendu',
      self::USER_SUSPENSION_UPDATED => 'Suspension modifiée',
      self::USER_REACTIVATED => 'Compte réactivé',
      self::USER_UPDATED_BY_ADMIN => 'Compte modifié par un administrateur',
      self::USER_DELETED_BY_ADMIN => 'Compte supprimé par un administrateur',
      self::SETTINGS_UPDATED => 'Réglages modifiés',
    };
  }

  /**
   * Famille (préfixe avant le point) : filtre de l'écran.
   */
  public function family(): string {
    return explode('.', $this->value, 2)[0];
  }
}
