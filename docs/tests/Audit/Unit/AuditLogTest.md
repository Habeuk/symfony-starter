# `AuditLogTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Unit/Audit/AuditLogTest.php` |
| **Type** | TestCase, sans base |
| **Domaine** | `Audit` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Ligne du journal | modification, suppression | refusées |
| 2 | Libellé d'objet de 300 caractères, puis vide | création | tronqué à 255 ; type utilisé à défaut |
| 3 | Contexte avec mot de passe, jeton, date, énumération, objet | nettoyage | secrets retirés, valeurs normalisées |
| 4 | Compte, objet avec `AuditSubjectInterface`, objet avec `getTitle()`, objet sans libellé | libellé | e-mail, libellé fourni, titre, « Type n° id » |
| 5 | Toutes les actions | libellé et famille | libellé non vide, valeur préfixée par la famille |
| 6 | Administrateur et comptes | règles de l'écouteur CRUD | seul un administrateur agissant sur un autre compte est tracé ; champs techniques et secrets ignorés |
