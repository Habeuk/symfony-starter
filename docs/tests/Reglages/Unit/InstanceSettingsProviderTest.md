# `InstanceSettingsProviderTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Unit/Settings/InstanceSettingsProviderTest.php` |
| **Type** | Unit |
| **Domaine** | `Reglages` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

Le fournisseur renvoie la devise enregistrée, sinon la valeur par défaut.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Ligne avec ` eur ` | `getCurrency()` | `EUR` |
| 2 | Aucune ligne | `getCurrency()` | Défaut `XAF` (paramètre fourni en minuscules, normalisé) |
| 3 | Devise vide ou `EURO` | `getCurrency()` | Défaut `XAF` |
| 4 | Nouvelle ligne | `getStatus()` | Active |

## 3. Données de test

- Double de `SettingsAppRepository`.

## 4. Résultat attendu

- 4 tests verts.
