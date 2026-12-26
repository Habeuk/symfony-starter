# `AccountSuspensionTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Unit/User/AccountSuspensionTest.php` |
| **Type** | Unit |
| **Domaine** | `Comptes` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

État de suspension porté par `User` et refus de connexion par `App\Security\UserChecker`.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Compte actif | Suspension sans date, puis réactivation | Suspendu même dans 10 ans ; motif nettoyé, auteur noté ; tout est effacé à la réactivation |
| 2 | Suspension jusqu'au 31/12 | Contrôle avant / à la date de fin | Suspendu avant, plus à la date de fin ; l'enregistrement reste |
| 3 | Motif de 1 050 caractères | Suspension | Motif tronqué à 1 000 |
| 4 | Compte suspendu jusqu'au 15/01/2027 08:30, motif « Fraude » | `checkPreAuth()` | Refus : « Votre compte est suspendu jusqu'au 15/01/2027 à 08:30. Motif : Fraude » |
| 5 | Compte non activé | `checkPreAuth()` | Refus avec `NOT_ACTIVATED_MESSAGE` |
| 6 | Compte actif et vérifié | `checkPreAuth()` | Accepté |
| 7 | Suspension sans date ni motif | `suspensionMessage()` | « Votre compte est suspendu. » |

## 3. Données de test

- Entités `User` non persistées.

## 4. Résultat attendu

- 7 tests verts.
