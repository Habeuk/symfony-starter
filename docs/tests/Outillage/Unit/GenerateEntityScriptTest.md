# `GenerateEntityScriptTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Unit/Tooling/GenerateEntityScriptTest.php` |
| **Type** | Unit (lance le script dans un dossier temporaire, `GENERATE_ENTITY_ROOT`) |
| **Domaine** | `Outillage` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

Le générateur produit des fichiers valides et conformes, sans jamais écraser l'existant.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Spécification avec les cinq types de champs et une contrainte unique | génération | 5 fichiers en PHP valide ; `UuidTrait`, table, contrainte `UNIQ_ARTICLE_NAME`, `activate()`, `getTitle()` ; rappel de la collection inverse |
| 2 | `"uuid": false` | génération puis seconde génération | pas de `UuidTrait` ; la seconde échoue : « Le fichier existe déjà » |
| 3 | `entity` en minuscules | génération | refus : « Champ "entity" invalide. » |

## 3. Données de test

- Dossier temporaire supprimé après chaque test.

## 4. Résultat attendu

- 3 tests verts.
