# `Comptes` — Inscription et activation par lien

| | |
| --- | --- |
| **Domaine** | `Comptes` |
| **Statut** | Livré |
| **Version** | 1.0 |
| **Date** | 26/12/2026 |
| **Références** | Lot 2 de la remontée Habeuk Agro → starter (parcours par défaut, sans code ni SMS) |

## 1. Objectif

Parcours d'inscription par défaut de tout nouveau projet : l'utilisateur crée lui-même son compte
(e-mail + mot de passe) ; le compte reste inactif tant qu'il n'a pas cliqué sur le lien reçu par e-mail.

## 2. Périmètre

### Inclus

- Création du compte, envoi du lien signé, activation au clic, renvoi du lien.
- Limites de débit sur l'inscription, le renvoi et la connexion à l'API.

### Exclu

- Code de vérification, SMS, inscription en plusieurs étapes (propres à Habeuk Agro).
- Suspension des comptes (lot 3), écrans du frontend.
- Nettoyage des comptes jamais activés.

## 3. Règles métier

1. `POST /api/user/register` crée le compte avec `isVerified = false`, `status = false`, rôle `ROLE_USER`,
   quoi qu'envoie le client. Elle ne sert qu'à créer : un corps contenant un `id` est refusé (400).
2. Le lien est signé par symfonycasts/verify-email (`Habeuk\HbkSymfony\Security\EmailVerifier`) ;
   il expire au bout d'une heure (durée par défaut du bundle).
3. Au clic (`GET /api/verify/email`), le compte passe à `isVerified = true` et `status = true`, puis le
   navigateur est redirigé vers `{frontend_url}/app/verification?status=success` (ou `status=error&…`).
4. Tant que le compte n'est pas activé, la connexion est refusée par `App\Security\UserChecker`
   (« Votre compte n'est pas encore validé… »).
5. `POST /api/user/resend-verification` renvoie un nouveau lien si un compte **non activé** existe ;
   la réponse est toujours la même (aucune information sur l'existence d'un compte).

**Limites de débit** (`config/packages/rate_limiter.yaml`, réponse 429 au-delà) :

| Route | Limite |
| --- | --- |
| `POST /api/user/register` | 5 / heure par IP |
| `POST /api/user/resend-verification` | 5 / heure par IP **et** 3 / heure par adresse e-mail (sans tenir compte de la casse) |
| `POST /api/login_check` | 5 essais / 15 min (`login_throttling`, par identifiant et par IP) |

## 4. Modèle de données

Aucun changement : les champs `isVerified`, `status` et `uuid` de `User` suffisent.

## 5. Contrat d'interface

### Routes / API

| Méthode | Route | Rôle | Accès |
| :---: | --- | --- | --- |
| GET | `/api/form-fields/UserAnonymousUser/create` | Formulaire d'inscription | Public |
| POST | `/api/user/register` | Crée le compte (201) et envoie le lien | Public, limité |
| POST | `/api/user/resend-verification` | `{ "email": "…" }` → `{ "message": "…" }` (200) | Public, limité |
| GET | `/api/verify/email?uuid=…&signature=…` | Active le compte, redirige vers le frontend | Public (lien signé) |

### Configuration

| Paramètre | Rôle | Valeur |
| --- | --- | --- |
| `frontend_url` | Redirection après le clic | `FRONTEND_URL`, sinon `http://localhost:5173` (`config/services.yaml`) |
| `email_notification` | Expéditeur des e-mails | `NOTIFICATION_EMAIL_VALUE` / `NOTIFICATION_EMAIL_NAME` (`.env.local`) ; repli `no-reply@example.test` en test seulement |

### Modèle d'e-mail

`templates/registration/confirmation_email.html.twig` — sobre, à personnaliser par projet. Variables :
`signedUrl`, `expiresAtMessageKey`, `expiresAtMessageData`, `userName` (+ `subject`, `email_from_name`,
`css_content` fournis par `SendMails`).

## 6. Sécurité et confidentialité

- Pas d'énumération des comptes par le renvoi (réponse identique).
- Les routes publiques sont isolées dans les pare-feu `register_form`, `register_api` et `verify_email_api` ;
  la modification d'un compte passe par le CRUD générique authentifié.
- `SendMails` ne lève pas d'exception en cas d'échec d'envoi (il journalise) : un compte peut être créé
  sans que l'e-mail parte ; l'utilisateur dispose alors du renvoi.

## 7. Tests

| Type | Fichier | Ce qui est vérifié |
| --- | --- | --- |
| Unit | `tests/Unit/User/RequestRateLimiterTest.php` | Cumul des limites IP / e-mail, clés insensibles à la casse |
| Unit | `tests/Unit/User/AccountActivationServiceTest.php` | Envoi et renvoi du lien selon l'état du compte |
| Functional | `tests/Functional/User/RegistrationRoutesTest.php` | Refus d'une modification, réponse générique, 429, redirection d'erreur |
| Functional | `tests/Functional/User/ActivationEmailTemplateTest.php` | Rendu du modèle d'e-mail |

**Non couvert automatiquement** (le starter n'a pas de base de test) : la création réelle du compte et
l'activation par un lien valide. À vérifier à la main sur un projet avec base : inscription → e-mail reçu →
clic → connexion acceptée.
