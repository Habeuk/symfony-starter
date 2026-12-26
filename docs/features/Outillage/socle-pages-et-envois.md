# `Outillage` — Gabarit de page, profils d'envoi et worker

| | |
| --- | --- |
| **Domaine** | `Outillage` |
| **Statut** | Livré |
| **Version** | 1.0 |
| **Date** | 26/12/2026 |

## 1. Gabarit de page (`templates/base.html.twig`)

| Bloc | Rôle |
| --- | --- |
| `head_meta` | Balises propres à la page dans `<head>` : description, lien canonique, Open Graph |
| `page_id` | Valeur de `<body data-page="…">`, pour cibler un script ou un style par page |

```twig
{% block head_meta %}<meta name="description" content="{{ article.summary }}">{% endblock %}
{% block page_id %}article{% endblock %}
```

## 2. Profils d'envoi de fichiers (`config/packages/file_uploader.yaml`)

| Profil | Taille max | Types |
| --- | --- | --- |
| `image` | 5 Mo | JPEG, PNG, WebP, AVIF |
| `document` | 10 Mo | PDF, Word, Excel, OpenDocument texte et tableur, CSV |

Chaque règle n'est écrite qu'à cet endroit : `FilesUploadJsType` (option `profile`) et la route
`POST /api/file-uploader/upload/{profil}` l'appliquent. Chaque projet ajoute ses profils.

## 3. Worker Messenger (`docs/deploiement/messenger-worker.service`)

Le starter envoie les e-mails sur la file `async` (`config/packages/messenger.yaml`) : **en production, sans
worker, aucun e-mail ne part** (activation, suspension). Le fichier est un modèle d'unité systemd
(`<PROJET>`, `<CHEMIN>` à remplacer) : installation, redémarrage après déploiement et journal sont décrits en tête.
En local : `php bin/console messenger:consume async -vv`.

## 4. Conventions

`UuidTrait` devient la règle par défaut des entités métier ou de contenu (voir CONVENTIONS.md, « Clé primaire »).
