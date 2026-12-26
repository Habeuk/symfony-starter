# `ActivationEmailTemplateTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Functional/User/ActivationEmailTemplateTest.php` |
| **Type** | Functional |
| **Domaine** | `Comptes` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## 1. Objectif

Le modèle `registration/confirmation_email.html.twig` se rend avec le contexte fourni par `EmailVerifier`.

## 2. Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Nom connu, lien signé, durée 1 h | Rendu | Lien présent (échappé), « Bonjour Awa Diallo, », durée traduite |
| 2 | Nom inconnu | Rendu | « Bonjour, » |

## 3. Données de test

- Contexte construit à la main (mêmes clés que `EmailVerifier::sendEmailConfirmation()`).

## 4. Résultat attendu

- 2 tests verts.
