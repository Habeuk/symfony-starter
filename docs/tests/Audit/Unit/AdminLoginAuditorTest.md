# `AdminLoginAuditorTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Unit/Audit/AdminLoginAuditorTest.php` |
| **Type** | TestCase, journal simulé |
| **Domaine** | `Audit` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Membre puis administrateur | connexion réussie | seule celle de l'administrateur est tracée, avec la méthode |
| 2 | Compte administrateur existant | échec de connexion | tracé sans auteur, objet = compte visé |
| 3 | Adresse inconnue, vide, ou compte non administrateur | échec | rien |
