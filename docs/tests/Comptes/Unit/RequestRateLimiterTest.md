# `RequestRateLimiterTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Unit/User/RequestRateLimiterTest.php` |
| **Type** | Unit |
| **Domaine** | `Comptes` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

Vérifier que plusieurs limites appliquées à une requête se cumulent et qu'un e-mail ne contourne pas la limite par la casse.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Limite de 2 par IP | 3 appels depuis la même IP | Le 3ᵉ est refusé ; une autre IP reste acceptée |
| 2 | Limites IP (10) et e-mail (1) | Même adresse depuis deux IP | Le 2ᵉ appel est refusé par la limite e-mail |
| 3 | Limite de 1 par e-mail | `Jean@Example.test` puis `  jean@example.TEST ` | Le 2ᵉ est refusé (même clé) |

## 3. Données de test

- `RateLimiterFactory` réelle, stockage `InMemoryStorage`.

## 4. Résultat attendu

- 3 tests verts.
