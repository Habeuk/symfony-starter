# `AccountSuspensionMailerTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Unit/User/AccountSuspensionMailerTest.php` |
| **Type** | Unit |
| **Domaine** | `Comptes` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

Les e-mails de suspension et de réactivation partent au titulaire avec le bon modèle et le bon contexte.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Awa Diallo, suspendue jusqu'au 15/01/2027, motif « Fraude » | `suspended()` | Modèle `emails/account/suspended.html.twig` ; contexte motif, date, nom, message ; envoyé à son adresse |
| 2 | Compte sans nom | `reactivated()` (envoi en échec) | Modèle `reactivated.html.twig`, nom remplacé par l'adresse, aucune exception |

## 3. Données de test

- Double de `SendMails`.

## 4. Résultat attendu

- 2 tests verts.
