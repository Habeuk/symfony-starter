# `CreateAdminCommandTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Unit/User/CreateAdminCommandTest.php` |
| **Type** | Unit |
| **Domaine** | `Comptes` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

`app:create-admin` crée un super-administrateur valide et refuse les saisies dangereuses ou incohérentes.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | — | Saisie de l'e-mail, prénom, nom, mot de passe ×2 | Compte persisté : super-administrateur, vérifié, mot de passe haché |
| 2 | Options `--email`, `--first-name`, `--last-name` | Saisie du mot de passe ×2 seulement | Compte persisté |
| 3 | Adresse déjà utilisée | Exécution | Code INVALID, « Un compte existe déjà », rien persisté |
| 4 | — | Deux mots de passe différents | Code INVALID, rien persisté |
| 5 | — | Mode non interactif (`-n`) | Code INVALID, rien persisté |
| 6 | — | `validatePassword()` 8 / 7 caractères | Accepté / refusé |

## 3. Données de test

- `CommandTester` ; doubles de `EntityManagerInterface`, `UserRepository`, `UserPasswordHasherInterface`.

## 4. Résultat attendu

- 6 tests verts.
