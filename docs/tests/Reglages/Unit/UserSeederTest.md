# `UserSeederTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Unit/Seed/UserSeederTest.php` |
| **Type** | Unit |
| **Domaine** | `Reglages` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

`app:seed:users` crée des comptes de test valides, n'écrit rien à la moindre erreur et refuse la production.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | `data/seed/users.yaml` livré | Simulation | 3 comptes à créer, aucune erreur, rien persisté |
| 2 | Modérateur (e-mail avec majuscules et espaces) + compte non activé | Import | Libellés attendus ; e-mail normalisé ; mot de passe haché ; `ROLE_USER` ajouté ; UUID conservé |
| 3 | UUID déjà en base | Import | Ignoré « (déjà présent) », rien persisté |
| 4 | UUID invalide, mot de passe court, rôle inconnu, e-mail en double (casse différente) | Import | Erreur explicite ; le compte valide du même fichier n'est pas écrit |
| 5 | Environnement `prod` | Import | Refusé |

## 3. Données de test

- Fichiers YAML temporaires ; doubles du dépôt, du hacheur, du validateur ; gestionnaire d'entités qui note les `persist`.

## 4. Résultat attendu

- 8 tests verts (dont 4 cas d'erreur).
