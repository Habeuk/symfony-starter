# CHANGELOG — Domaine `Outillage`

## [Ajout] — 26/12/2026

- `bin/generate-entity.php` (repris d'Habeuk Agro) : `UuidTrait` par défaut (`"uuid": false` pour s'en passer),
  spécification en argument ou sur l'entrée standard.
- Fonction Twig `member_url()`.
- Blocs `head_meta` et `page_id` dans `templates/base.html.twig`.
- Profils d'envoi génériques `image` et `document`.
- Modèle d'unité systemd du worker Messenger (`docs/deploiement/messenger-worker.service`).

## [Modification] — 26/12/2026

- CONVENTIONS.md : `UuidTrait` par défaut sur les entités métier ou de contenu.
