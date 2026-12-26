# CHANGELOG — Domaine `Recherche`

## [Ajout] — 26/12/2026

- `App\Service\Search\SearchText` et fonction DQL `UNACCENT_LOWER` (reprises d'Habeuk Agro).
- Différence avec Habeuk Agro : les listes de caractères sont écrites en littéraux SQL sans `Connection::quote()`,
  qui ouvrait une connexion à la seule génération du SQL.
- Appliquée à la recherche des comptes (`/api/admin/users?q=`) et du journal d'activité (`/api/admin/audit-logs?q=`).
