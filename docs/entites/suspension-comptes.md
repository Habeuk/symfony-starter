# Proposition de modèle de données — « Suspension des comptes »

> **Statut : validée le 26/12/2026 (D1 à D6), implémentée.** Fiche technique : [features/Comptes/suspension.md](../features/Comptes/suspension.md)
> Version : 1.0 — Date : 26/12/2026
> Origine : reprise générique de la suspension d'Habeuk Agro (lot 3 de la remontée vers le starter).
> Conventions applicables : [CONVENTIONS.md](../CONVENTIONS.md)

## 1. Origine de chaque besoin

| Réf. | Besoin | Source (Habeuk Agro) |
| :---: | --- | --- |
| E1 | Un administrateur suspend un compte, avec un motif, pour une durée donnée ou sans limite | `UserSuspensionService::suspend()` |
| E2 | Un compte suspendu ne peut plus se connecter, et ses sessions ouvertes sont coupées | `App\Security\UserChecker`, `RefreshTokenRevoker` |
| E3 | L'administrateur réactive le compte ; une suspension datée prend fin seule | `reactivate()`, `User::isSuspended()` |
| E4 | Savoir qui a suspendu, quand et pourquoi ; tracer au journal d'activité | champs `suspended*`, `AuditAction::USER_SUSPENDED…` |
| E5 | Lister et rechercher les comptes, filtrer les suspendus | `GET /api/admin/users` |

## 2. Vue d'ensemble

| # | Entité | Priorité | Réf. | Rôle en une phrase |
| :---: | --- | :---: | :--- | --- |
| 1 | `User` (champs ajoutés) | 🟢 Noyau | E1–E4 | État de suspension du compte. |

```text
User ──n..1── User   (suspendedBy : l'administrateur auteur, SET NULL à sa suppression)
```

## 3. Détail des entités

### 3.1 `User` — champs ajoutés 🟢

Copie à l'identique d'Habeuk Agro.

| Champ | Type | Contraintes | Justification |
| --- | --- | --- | --- |
| `suspendedAt` | datetime_immutable | nullable | null = compte non suspendu |
| `suspendedUntil` | datetime_immutable | nullable | null avec `suspendedAt` renseigné = sans limite de durée |
| `suspensionReason` | text | nullable, 1 000 caractères max (constante `SUSPENSION_REASON_MAX_LENGTH`) | Motif communiqué au titulaire |
| `suspendedBy` | ManyToOne `User` | nullable, `ON DELETE SET NULL`, colonne `suspended_by_id` | Auteur de la suspension |

**Index** : `IDX_USER_SUSPENDED_AT` (filtre « suspendus » de la liste d'administration).

**Méthodes** : `isSuspended(?now)` (vrai si `suspendedAt` est renseigné et que `suspendedUntil` est vide ou à venir),
`suspend(by, reason, ?until, ?now)`, `reactivate()`, et les accesseurs.

**Note** : la suspension est distincte de `status` (qui vaut `false` tant que le compte n'est pas activé par le lien du lot 2)
et de `isVerified`.

## 4. Décisions à trancher

| Réf. | Question | Recommandation |
| :---: | --- | --- |
| **D1** | Prévenir le titulaire ? Habeuk Agro passe par son module de notifications (absent du starter) et prévient aussi ses interlocuteurs (demandes, commandes). | **Un e-mail simple au titulaire** (suspension avec motif et date de fin ; réactivation), via `SendMails` et un modèle Twig. Pas de notification aux tiers (métier). |
| **D2** | Qui peut être suspendu ? | Comme Habeuk Agro : réservé aux administrateurs ; **jamais soi-même**, **jamais un super-administrateur**. |
| **D3** | Que faire des contenus d'un compte suspendu ? Habeuk Agro masque ses offres du site public. | **Rien dans le starter** (aucun contenu public générique). La fiche expliquera comment brancher `isSuspended()` dans un filtre de visibilité. |
| **D4** | Préfixe de l'API | `/api/admin/users` (liste, recherche, filtre « suspendus », `POST /{id}/suspend`, `POST /{id}/reactivate`), comme Habeuk Agro. |
| **D5** | `app:create-admin` du starter : nom « StephaneK Armand » écrit en dur, aucun contrôle. | **La réécrire** : e-mail validé et refusé s'il existe déjà, prénom et nom demandés (sans valeur par défaut), mot de passe masqué de 8 caractères minimum, demandé deux fois. Options `--email`, `--first-name`, `--last-name` pour l'automatisation ; le mot de passe reste toujours saisi en masqué (jamais dans l'historique du shell). |
| **D6** | `UserChecker` | Remplacer celui du bundle par `App\Security\UserChecker` (compte non activé **ou** suspendu refusé, avec un message donnant la date de fin et le motif), branché sur tous les pare-feu. |

## 5. Ce qui n'est pas dans ce lot

- Modification ou suppression d'un compte par un administrateur : déjà couvertes par le CRUD générique et tracées par le journal (lot 1).
- Écrans du frontend.

## 6. Historique du document

| Version | Date | Changements |
| :---: | --- | --- |
| 0.1 | 26/12/2026 | Création — proposition initiale |
| 1.0 | 26/12/2026 | Validée telle quelle et implémentée |
