# `SettingsAuditTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Unit/Settings/SettingsAuditTest.php` |
| **Type** | Unit |
| **Domaine** | `Reglages` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

`AdminCrudAuditListener` inscrit la création et la modification des réglages au journal, dans le même flush.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Devise XAF → EUR (+ `updatedAt`) | `onFlush` | Une ligne `settings.updated`, `changes.currency` = XAF → EUR, auteur = administrateur connecté |
| 2 | Seul `updatedAt` change | `onFlush` | Aucune ligne |
| 3 | Ligne créée (XAF) | `onFlush` | Une ligne `{created: true, currency: XAF}` |

## 3. Données de test

- Doubles de `UnitOfWork`, `EntityManagerInterface`, `Security`.

## 4. Résultat attendu

- 3 tests verts.
