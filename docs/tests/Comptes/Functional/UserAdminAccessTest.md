# `UserAdminAccessTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Functional/User/UserAdminAccessTest.php` |
| **Type** | Functional |
| **Domaine** | `Comptes` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

L'API `/api/admin/users` n'est pas accessible sans authentification.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Aucun jeton | `GET /api/admin/users` puis `POST /api/admin/users/2/suspend` | 401 dans les deux cas |

## 3. Données de test

- Aucune ; les clés JWT de test sont résolues par les valeurs de repli de `config/services.yaml`.

## 4. Résultat attendu

- 1 test vert. Le refus d'un compte non administrateur (403) n'est pas couvert : il exige un compte en base.
