# `AuditLogQueryTest`

| | |
| --- | --- |
| **Fichier de test** | `tests/Integration/Audit/AuditLogQueryTest.php` |
| **Type** | KernelTestCase, sans requête en base |
| **Domaine** | `Audit` |
| **Statut** | Livré |
| **Date** | 26/12/2026 |

## Scénarios

| # | Given | When | Then |
| :---: | --- | --- | --- |
| 1 | Famille, objet, période, recherche | lecture des filtres | actions de la famille, borne « au » incluse |
| 2 | Action hors de la famille | lecture | aucun résultat |
| 3 | Action inconnue | lecture | refus |
| 4 | Tous les filtres | requête Doctrine | SQL valide sur `audit_log`, trié par date ; recherche sans casse ni accents (`TRANSLATE(LOWER(`) |
