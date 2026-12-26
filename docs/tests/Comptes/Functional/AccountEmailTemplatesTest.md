# `AccountEmailTemplatesTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Functional/User/AccountEmailTemplatesTest.php` |
| **Type** | Functional |
| **Domaine** | `Comptes` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

Les modèles `templates/emails/account/` se rendent avec le contexte de `AccountSuspensionMailer`.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Nom, date de fin, motif contenant `<script>` | Rendu de `suspended` | Salutation nominative, date formatée, motif échappé |
| 2 | Ni nom, ni date, ni motif | Rendu de `suspended` | « Bonjour, », « jusqu'à sa réactivation », pas de bloc « Motif » |
| 3 | — | Rendu de `reactivated` | « vous pouvez vous connecter » |

## 3. Données de test

- Contexte construit à la main.

## 4. Résultat attendu

- 3 tests verts.
