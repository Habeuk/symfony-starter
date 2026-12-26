# CHANGELOG — Domaine `Comptes`

## [Modification] — 26/12/2026 — Recherche sans accents

- La recherche de `/api/admin/users?q=` ignore la casse et les accents (voir [Recherche](../Recherche/recherche-sans-accents.md)).

## [Ajout] — 26/12/2026 — Suspension des comptes

- Champs de suspension sur `User` (SQL dans [suspension.md](suspension.md)).
- `UserSuspensionService`, `AccountSuspensionMailer` et modèles `templates/emails/account/`.
- API `/api/admin/users` (liste, recherche, suspension, réactivation) ; règle `^/api/admin` → `ROLE_ADMIN`.
- `App\Security\UserChecker` (compte non activé ou suspendu refusé) sur tous les pare-feu, à la place de celui du bundle.
- `App\Security\RefreshTokenRevoker`.

## [Correction] — 26/12/2026 — `app:create-admin`

- Prénom et nom ne sont plus écrits en dur (« StephaneK Armand ») ; e-mail contrôlé et refusé s'il existe déjà ; mot de passe
  masqué, 8 caractères minimum, demandé deux fois ; options `--email`, `--first-name`, `--last-name`.
- Valeurs de repli des clés JWT en environnement de test (`config/services.yaml`, `when@test`).

## [Ajout] — 26/12/2026

- Renvoi du lien d'activation : `POST /api/user/resend-verification` (réponse générique).
- `AccountActivationService` et `App\Security\RequestRateLimiter`.
- Limites de débit : inscription, renvoi (`config/packages/rate_limiter.yaml`) et `login_throttling`
  sur `/api/login_check`.

## [Correction] — 26/12/2026

- Le lien d'activation ne pouvait pas partir : modèle `registration/confirmation_email.html.twig` absent.
- Le clic sur le lien échouait : paramètre `frontend_url` absent (ajouté dans `config/services.yaml`,
  surchargé par `FRONTEND_URL`).
- `POST /api/user/register` ne sert plus qu'à créer un compte (400 si un `id` est transmis).
- Erreur PHPStan de `RegistrationController` (`baseFormEntityDefinition()` appelé avec 3 arguments).
- Pare-feu `auth_public_api` et règle d'accès associée supprimés : ils visaient des routes inexistantes.
- Valeurs de repli de `NOTIFICATION_EMAIL_*` en environnement de test (`.env.local` n'y est pas chargé).
