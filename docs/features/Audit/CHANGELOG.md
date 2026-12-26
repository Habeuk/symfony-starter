# CHANGELOG — Domaine `Audit`

## [Modification] — 26/12/2026 — Recherche sans accents

- La recherche de `/api/admin/audit-logs?q=` ignore la casse et les accents (voir [Recherche](../Recherche/recherche-sans-accents.md)).

## [Ajout] — 26/12/2026 — Réglages de l'instance

- Action `settings.updated` (création et modification de `SettingsApp`, ancienne et nouvelle valeur) — voir [Reglages](../Reglages/reglages-et-seeds.md).

## [Ajout] — 26/12/2026 — Suspension des comptes

- Actions `user.suspended`, `user.suspension_updated`, `user.reactivated` (voir [Comptes/suspension.md](../Comptes/suspension.md)).

## [Ajout] — 26/12/2026

- Journal d'activité repris d'Habeuk Agro et rendu générique : entité `AuditLog`, `AuditLogger`,
  `AdminLoginAuditor`, `AdminCrudAuditListener`, API `/api/admin/audit-logs`, commande
  `app:audit-log:anonymize-ip`, outils `ApiJsonTrait` et `ApiRequestTrait`.

## [Correction] — 26/12/2026

- Le starter ne démarrait plus : `AdminLoginAuditSubscriber` dépendait d'une classe absente.
- Paramètre `app.base_url` ajouté (`config/services.yaml`, valeur par défaut `http://localhost`,
  surchargée par `APP_BASE_URL`) : exigé par `FilesNormalizer` du file-uploader-bundle.
