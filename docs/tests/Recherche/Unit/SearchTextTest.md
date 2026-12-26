# `SearchTextTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Unit/Search/SearchTextTest.php` |
| **Type** | Unit |
| **Domaine** | `Recherche` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

La normalisation PHP et la transformation SQL restent cohérentes, et les jokers saisis ne sont pas interprétés.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | `  Pêche   ET  Maïs `, `Ngaoundéré`, `HÉLÈNE`, blancs seuls | `normalize()` | `peche et mais`, `ngaoundere`, `helene`, chaîne vide |
| 2 | `100%`, `a_b`, `c:\` | `containsPattern()` / `prefixPattern()` | `%`, `_` et `\` échappés |
| 3 | Table des accents | `translateArguments()` | Deux listes de même longueur, cible en ASCII |
| 4 | `àé`, `l'été` | `UnaccentLower::literal()` | `'àé'`, `'l''été'` |

## 3. Données de test

- Aucune.

## 4. Résultat attendu

- 4 tests verts.
