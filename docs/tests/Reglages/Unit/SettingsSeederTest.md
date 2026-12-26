# `SettingsSeederTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Unit/Seed/SettingsSeederTest.php` |
| **Type** | Unit |
| **Domaine** | `Reglages` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

`app:seed:settings` crée la ligne de réglages une seule fois, avec les valeurs par défaut si besoin.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | `data/seed/settings.yaml` livré | Import | Ligne créée, devise XAF |
| 2 | Fichier sans devise, défaut EUR | Simulation | « Réglages (devise EUR) », rien persisté |
| 3 | Ligne déjà en base (USD) | Import | Ignoré, rien persisté |
| 4 | UUID et devise invalides | Import | 2 erreurs, rien persisté |
| 5 | Bilans réussi / en erreur | `SeedReportPrinter::print()` | Codes SUCCESS / FAILURE et textes attendus |

## 3. Données de test

- Fichiers YAML temporaires ; double de `SettingsAppRepository`.

## 4. Résultat attendu

- 5 tests verts.
