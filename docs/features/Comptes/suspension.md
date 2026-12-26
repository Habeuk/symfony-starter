# `Comptes` — Administration et suspension des comptes

| | |
| --- | --- |
| **Domaine** | `Comptes` |
| **Statut** | Livré |
| **Version** | 1.0 |
| **Date** | 26/12/2026 |
| **Références** | [Proposition validée](../../entites/suspension-comptes.md) (D1 à D6) — lot 3 de la remontée Habeuk Agro → starter |

## 1. Objectif

Permettre à un administrateur de lister et rechercher les comptes, de suspendre un compte (avec un motif,
pour une durée donnée ou sans limite) et de le réactiver ; créer le premier super-administrateur en ligne de commande.

## 2. Périmètre

### Inclus

- Champs de suspension sur `User`, `App\Service\User\UserSuspensionService`, API `/api/admin/users`.
- `App\Security\UserChecker` : refuse les comptes non activés ou suspendus, sur tous les pare-feu.
- `App\Security\RefreshTokenRevoker` : coupe les sessions du compte suspendu.
- E-mails au titulaire (suspension, réactivation).
- Commande `app:create-admin` réécrite.

### Exclu

- Effets métier (masquer les contenus publics du compte, prévenir ses interlocuteurs) : à brancher par projet (§8).
- Modification et suppression d'un compte : CRUD générique, tracé par le journal d'activité.
- Écrans du frontend.

## 3. Règles métier

1. Seul un administrateur (`ROLE_ADMIN` ou `ROLE_SUPER_ADMIN`) suspend ou réactive ; jamais son propre compte,
   jamais un super-administrateur (409).
2. Le motif est obligatoire (balises retirées), 1 000 caractères au maximum ; la date de fin, facultative, doit être future (422).
3. Suspendre un compte déjà suspendu modifie le motif et la date de fin (action `user.suspension_updated`).
4. Une suspension datée prend fin seule : `isSuspended()` redevient faux à la date de fin. L'enregistrement
   (`suspendedAt`…) reste jusqu'à la réactivation, ce qui garde le compte dans le filtre « suspendus ».
5. Un compte suspendu est refusé à la connexion **et** à chaque requête authentifiée (le contrôle JWT passe par
   `UserChecker::checkPreAuth()`) ; ses jetons de rafraîchissement sont supprimés.
6. Message montré au titulaire : « Votre compte est suspendu[ jusqu'au JJ/MM/AAAA à HH:MM]. Motif : … ».
7. Chaque suspension, modification et réactivation est inscrite au journal d'activité (`user.suspended`,
   `user.suspension_updated`, `user.reactivated`), avec le motif et la date de fin.
8. Le titulaire reçoit un e-mail à la suspension (motif, date de fin) et à la réactivation. Un échec d'envoi
   n'annule pas la décision : il est journalisé.

## 4. Modèle de données

| Entité | Changement | Référence |
| --- | --- | --- |
| `User` | Ajout de `suspendedAt`, `suspendedUntil`, `suspensionReason`, `suspendedBy` (FK `SET NULL`), index `IDX_USER_SUSPENDED_AT` | [suspension-comptes.md](../../entites/suspension-comptes.md) |

**SQL à appliquer** (PostgreSQL ; dans un nouveau projet, `make:migration` produit l'équivalent) :

```sql
ALTER TABLE "user" ADD suspended_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL;
ALTER TABLE "user" ADD suspended_until TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL;
ALTER TABLE "user" ADD suspension_reason TEXT DEFAULT NULL;
ALTER TABLE "user" ADD suspended_by_id INT DEFAULT NULL;
ALTER TABLE "user" ADD CONSTRAINT FK_8D93D64914878AA7 FOREIGN KEY (suspended_by_id) REFERENCES "user" (id) ON DELETE SET NULL NOT DEFERRABLE;
CREATE INDEX IDX_USER_SUSPENDED_AT ON "user" (suspended_at);
CREATE INDEX IDX_8D93D64914878AA7 ON "user" (suspended_by_id);
```

## 5. Contrat d'interface

### Routes / API

Toutes exigent `ROLE_ADMIN` (`#[IsGranted]` + règle `^/api/admin` de `access_control`).

| Méthode | Route | Rôle |
| :---: | --- | --- |
| GET | `/api/admin/users?q=&suspended=1&page=&limit=` | Liste paginée (20 par défaut, 50 au plus), du plus récent au plus ancien ; `q` cherche dans l'e-mail, le prénom, le nom, le téléphone |
| POST | `/api/admin/users/{id}/suspend` | Corps `{"reason": "…", "until": "2027-01-31T23:59:00+01:00" \| null}` |
| POST | `/api/admin/users/{id}/reactivate` | — |

Réponse d'un compte : `id`, `uuid`, `fullName`, `email`, `phone`, `roles`, `isVerified`, `isSuperAdmin`, `createdAt`,
`suspension` (`null` ou `{active, at, until, reason, by}`). Erreurs : 404 compte introuvable, 409 action interdite, 422 donnée invalide.

### Commande

```bash
php bin/console app:create-admin
php bin/console app:create-admin --email=admin@example.com --first-name=Awa --last-name=Diallo
```

Crée un super-administrateur vérifié et actif. L'e-mail est refusé s'il existe déjà. Le mot de passe (8 caractères
minimum) est toujours saisi en masqué, deux fois : la commande refuse le mode non interactif (`-n`).

### Modèles d'e-mail

`templates/emails/account/_layout.html.twig` (gabarit commun), `suspended.html.twig`, `reactivated.html.twig`.

## 6. Sécurité et confidentialité

- Le motif est communiqué au titulaire : le rédiger en conséquence.
- `password` n'apparaît jamais dans la réponse de l'API.

## 7. Tests

| Type | Fichier | Ce qui est vérifié |
| --- | --- | --- |
| Unit | `tests/Unit/User/AccountSuspensionTest.php` | État de suspension, fin automatique, refus de connexion et message |
| Unit | `tests/Unit/User/UserSuspensionServiceTest.php` | Règles, journal, coupure des sessions, e-mails |
| Unit | `tests/Unit/User/AccountSuspensionMailerTest.php` | Modèle, contexte et destinataire des e-mails |
| Unit | `tests/Unit/User/CreateAdminCommandTest.php` | Création interactive ou par options, refus |
| Integration | `tests/Integration/User/UserAdminQueryTest.php` | Requête de la liste, données renvoyées |
| Functional | `tests/Functional/User/AccountEmailTemplatesTest.php` | Rendu des e-mails |
| Functional | `tests/Functional/User/UserAdminAccessTest.php` | Accès refusé sans authentification |

**Non couvert automatiquement** (pas de base de test) : la suppression réelle des jetons et l'appel de l'API par un
administrateur connecté.

## 8. Étendre dans un projet

- **Masquer les contenus d'un compte suspendu** : dans le filtre de visibilité ou la requête publique de l'entité,
  joindre le propriétaire et ajouter `owner.suspendedAt IS NULL OR owner.suspendedUntil <= :now`.
- **Autres effets** (prévenir les interlocuteurs, geler des commandes…) : les ajouter dans
  `UserSuspensionService::suspend()` / `reactivate()`.
