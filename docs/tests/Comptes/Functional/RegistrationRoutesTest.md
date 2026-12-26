# `RegistrationRoutesTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Functional/User/RegistrationRoutesTest.php` |
| **Type** | Functional |
| **Domaine** | `Comptes` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

Routes publiques d'inscription : accessibles sans JWT, garde-fous et limites de débit, sans base de données.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | — | `POST /api/user/register` avec un `id` | 400 « Cette route sert uniquement à créer un compte. » |
| 2 | — | `POST /api/user/register` avec un corps non JSON | 400 |
| 3 | — | `POST /api/user/resend-verification` adresse invalide | 200, message générique, aucun renvoi |
| 4 | Même adresse (casse variable), 3 IP | 4 demandes | 3 × 200 puis 429 |
| 5 | Même IP, 5 adresses | 6 demandes | 5 × 200 puis 429 |
| 6 | — | `GET /api/verify/email` sans paramètre | Redirection `…/app/verification?status=error&code=invalid_params` |

## 3. Données de test

- `AccountActivationService` remplacé par un double (nombre de renvois attendu).
- Le pool `cache.rate_limiter` est vidé avant chaque test.

## 4. Résultat attendu

- 6 tests verts.
