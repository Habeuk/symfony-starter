# `UserSuspensionServiceTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Unit/User/UserSuspensionServiceTest.php` |
| **Type** | Unit |
| **Domaine** | `Comptes` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

Règles d'autorisation et effets de `UserSuspensionService` (journal, sessions, e-mails), sans base de données.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Administrateur, compte membre | Suspension avec motif HTML et date | Balises retirées ; jetons révoqués puis e-mail envoyé ; journal `user.suspended` avec auteur et motif |
| 2 | Compte déjà suspendu | Nouvelle suspension | Journal `user.suspension_updated`, motif remplacé |
| 3 | Compte suspendu | Réactivation | Plus suspendu ; journal `user.reactivated` avec l'ancien motif ; e-mail de réactivation |
| 4 | Compte non suspendu | Réactivation | `DomainException` |
| 5 | Auteur non administrateur, soi-même, super-administrateur | Suspension | `DomainException`, rien de modifié, rien journalisé, aucun e-mail |
| 6 | Motif vide (après retrait des balises), trop long, date passée | Suspension | `InvalidArgumentException`, rien de modifié |

## 3. Données de test

- `SpyAuditLogger` ; doubles de `EntityManagerInterface`, `RefreshTokenRevoker`, `AccountSuspensionMailer` qui notent les appels dans l'ordre.
- Date de référence fixe (26/12/2026 10:00).

## 4. Résultat attendu

- 10 tests verts (dont 6 cas interdits).
