# `AccountActivationServiceTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Unit/User/AccountActivationServiceTest.php` |
| **Type** | Unit |
| **Domaine** | `Comptes` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

Le lien d'activation n'est envoyé qu'aux comptes non activés, et jamais pour une adresse invalide.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Un compte | `sendActivationLink()` | `EmailVerifier` appelé avec la route `api_verify_email` |
| 2 | Compte non activé | `resend('  membre@example.test ')` | Adresse nettoyée, lien envoyé, `true` |
| 3 | Compte déjà activé | `resend()` | Aucun envoi, `false` |
| 4 | Adresse inconnue | `resend()` | Aucun envoi, `false` |
| 5 | Adresse invalide ou vide | `resend()` | Aucune requête en base, aucun envoi |

## 3. Données de test

- Doubles de `UserRepository` et `EmailVerifier`.

## 4. Résultat attendu

- 5 tests verts.
