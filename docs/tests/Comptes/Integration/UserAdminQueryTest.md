# `UserAdminQueryTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Integration/User/UserAdminQueryTest.php` |
| **Type** | Integration |
| **Domaine** | `Comptes` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

Requête de la liste d'administration des comptes et données renvoyées par l'API, sans interroger la base.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Recherche `  Dia%llo `, filtre « suspendus » | Génération du SQL | Recherche sans casse ni accents (`TRANSLATE(LOWER(`), `suspended_at IS NOT NULL`, tri par date de création puis id ; joker `%` neutralisé |
| 2 | Aucun filtre | Génération du SQL | Pas de `WHERE` |
| 2 bis | Recherche `Hélène` | Paramètre de recherche | `%helene%` (insensible aux accents) |
| 3 | Compte suspendu par Awa Diallo | `UserAdminController::present()` | id, e-mail, suspension active avec motif et auteur ; pas de mot de passe |

## 3. Données de test

- Noyau Symfony démarré (`EntityManager` sans connexion), entités non persistées.

## 4. Résultat attendu

- 4 tests verts.
