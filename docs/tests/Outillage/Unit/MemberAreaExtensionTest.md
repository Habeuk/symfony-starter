# `MemberAreaExtensionTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Unit/Twig/MemberAreaExtensionTest.php` |
| **Type** | Unit |
| **Domaine** | `Outillage` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

`member_url()` construit des URL absolues propres vers l'espace membre.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Base avec barre finale | `/login`, `account`, sans chemin | pas de double barre ; racine par défaut |
| 2 | Paramètres dont une URL, une valeur vide et une nulle | `memberUrl()` | URL encodée ; vides et nulles ignorées |

## 3. Données de test

- Aucune.

## 4. Résultat attendu

- 2 tests verts.
