# CHANGELOG — Domaine `Reglages`

## [Ajout] — 26/12/2026

- Entité `SettingsApp` (ligne unique, menu en consultation et modification), `InstanceSettingsProvider`,
  paramètre `app.default_currency` (SQL dans [reglages-et-seeds.md](reglages-et-seeds.md)).
- Action `settings.updated` et branche « réglages » de `AdminCrudAuditListener`.
- Outillage des seeds : `SeedReport`, `SeedReportPrinter`, `SeedUserResolver`, `UserSeeder`, `SettingsSeeder`.
- Commandes `app:seed:users` et `app:seed:settings` ; fichiers d'exemple `data/seed/users.yaml` et `settings.yaml`.
