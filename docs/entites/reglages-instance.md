# Proposition de modèle de données — « Réglages de l'instance »

> **Statut : validée le 26/12/2026 (D1 à D5), implémentée.** Fiche technique : [features/Reglages/reglages-et-seeds.md](../features/Reglages/reglages-et-seeds.md)
> Version : 1.0 — Date : 26/12/2026
> Origine : reprise générique de `SettingsApp` d'Habeuk Agro (lot 5 de la remontée vers le starter).
> Conventions applicables : [CONVENTIONS.md](../CONVENTIONS.md)

## 1. Origine de chaque besoin

| Réf. | Besoin | Source (Habeuk Agro) |
| :---: | --- | --- |
| E1 | Réglages propres à l'instance, modifiables par un administrateur sans déploiement (devise…) | `SettingsApp`, menu « Paramètres de l'application » |
| E2 | Lire ces réglages partout dans le code, avec une valeur de repli si rien n'est enregistré | `InstanceSettingsProvider` |
| E3 | Tracer chaque modification au journal d'activité (ancienne et nouvelle valeur) | `AuditAction::SETTINGS_UPDATED`, `AdminCrudAuditListener` |
| E4 | Créer la ligne de réglages à l'installation | `SettingsSeeder` + `data/seed/settings.yaml` |

## 2. Vue d'ensemble

| # | Entité | Priorité | Réf. | Rôle en une phrase |
| :---: | --- | :---: | :--- | --- |
| 1 | `SettingsApp` (nouvelle) | 🟢 Noyau | E1–E4 | Une seule ligne : les réglages de l'instance. |

```text
SettingsApp   (aucune relation)
```

## 3. Détail des entités

### 3.1 `SettingsApp` 🟢

| Champ | Type | Contraintes | Justification |
| --- | --- | --- | --- |
| `id` | int | PK, auto | Convention |
| `uuid` | uuid | unique (`UuidTrait`) | Seed par UUID fixe (convention) |
| `currency` | string(3) | non nul, code ISO 4217 en majuscules (`/^[A-Z]{3}$/`) | Devise de l'instance — premier réglage, exemple pour les suivants |
| `status` | bool | `StatusTrait`, vrai à la création | Le fournisseur lit la ligne active |
| `createdAt` / `updatedAt` | datetime | lifecycle callbacks | Convention |

**Exposition** : DTO `SettingsAppDto`, `SettingsAppFormType`, `SettingsAppVisibilityFilter` (référentiel global),
menu « Paramètres de l'application » réservé aux administrateurs.

**Lecture dans le code** : `App\Service\Settings\InstanceSettingsProvider::getCurrency()` (ligne active la plus ancienne,
sinon la valeur par défaut). Chaque nouveau réglage = un champ + un accesseur dans le fournisseur.

## 4. Décisions à trancher

| Réf. | Question | Recommandation |
| :---: | --- | --- |
| **D1** | Devise par défaut (Habeuk Agro : `XAF` écrit en dur) | **Paramètre `app.default_currency`** dans `config/services.yaml` (valeur `XAF`), utilisé par l'entité, le fournisseur et le seed : chaque projet le change à un seul endroit. |
| **D2** | Une seule ligne ? Habeuk Agro autorise création et suppression dans le menu (plusieurs lignes possibles, la plus ancienne active l'emporte). | **Ligne unique** : menu en **consultation et modification seulement** (ni création ni suppression) ; la ligne est créée par `app:seed:settings`. Sans ligne, le fournisseur renvoie les valeurs par défaut. |
| **D3** | Journal d'activité | Ajouter `SETTINGS_UPDATED` (`settings.updated`) et la branche « réglages » de `AdminCrudAuditListener` (ancienne → nouvelle valeur, champs techniques ignorés), comme Habeuk Agro. |
| **D4** | Outillage des seeds (hors entité) | Reprendre `SeedReport` (bilan créés / ignorés / erreurs), `SeedUserResolver` (rattacher un contenu seedé à un compte par UUID), `app:seed:users` et `app:seed:settings` (options `--file`, `--dry-run`), avec `data/seed/users.yaml` et `settings.yaml` d'exemple. |
| **D5** | `app:seed:users` adapté au starter | Champs : `uuid`, `email`, `password`, `phone`, `firstName`, `lastName`, `roles`, `verified` (défaut vrai), `status` (défaut vrai). Retirés : profils, CGU, inscription incomplète, téléphone vérifié (propres à Habeuk Agro). Mot de passe : 8 caractères minimum (même règle que `app:create-admin`). Refusé en production, tout-ou-rien, relançable sans doublon (compte d'UUID existant ignoré). Domaine des exemples : `@example.test`. |

## 5. Ce qui n'est pas dans ce lot

- Autres réglages (nom du site, fuseau horaire…) : à ajouter par projet, sur le modèle de `currency`.
- Seeds métier (catalogue, villes…) : propres à chaque projet ; ils réutilisent `SeedReport` et `SeedUserResolver`.
- Écrans du frontend (le CRUD générique suffit).

## 6. Historique du document

| Version | Date | Changements |
| :---: | --- | --- |
| 0.1 | 26/12/2026 | Création — proposition initiale |
| 1.0 | 26/12/2026 | Validée telle quelle et implémentée ; la colonne `currency` n'a pas de valeur par défaut en base (D1 : la valeur par défaut vient du paramètre) |
