# `Outillage` — Générateur d'entité

| | |
| --- | --- |
| **Domaine** | `Outillage` |
| **Statut** | Livré |
| **Version** | 1.0 |
| **Date** | 26/12/2026 |
| **Références** | Lot 8 de la remontée Habeuk Agro → starter |

## 1. Objectif

Créer en une commande les cinq fichiers qu'exige une entité ([CONVENTIONS.md](../../CONVENTIONS.md#-entités-et-base-de-données)),
déjà conformes : Entity, DTO, FormType, Repository, VisibilityFilter.

## 2. Utilisation

```bash
php bin/generate-entity.php spec.json      # ou : php bin/generate-entity.php < spec.json
```

Le script est un outil de développement : il n'est pas chargé par l'application. Il **n'écrase jamais** un
fichier existant (arrêt avant toute écriture). Il ne crée ni migration ni collection inverse : il les rappelle.

Après génération :

1. relire les fichiers, compléter `getTitle()` si l'entité n'a pas de champ `name`, ajuster le filtre de visibilité
   (le squelette est un référentiel global : visible selon `MenuFrontendConfig`) ;
2. ajouter les collections inverses rappelées en fin d'exécution ;
3. produire la migration (`make:migration`), la relire, puis l'appliquer.

## 3. Spécification (JSON)

```json
{
  "entity": "Article",
  "table": "article",
  "description": "Article du blog.",
  "uuid": true,
  "status_label": "Publié",
  "menu": { "label": "Articles", "icon": "pi pi-book", "order": 20, "roles": ["ROLE_ADMIN", "ROLE_SUPER_ADMIN"] },
  "fields": [
    { "name": "name", "type": "string", "label": "Titre", "required": true, "length": 150, "reference": true, "sortable": true },
    { "name": "body", "type": "text", "label": "Contenu" },
    { "name": "position", "type": "int", "label": "Position", "default": 0, "min": 0, "max": 100 },
    { "name": "featured", "type": "bool", "label": "À la une" },
    { "name": "author", "type": "entity", "target": "User", "label": "Auteur", "inversedBy": "articles", "onDelete": "SET NULL", "display_fields": ["email"], "search_fields": ["email"] }
  ],
  "unique": [ { "fields": ["name"], "message": "Ce titre existe déjà." } ]
}
```

| Clé | Obligatoire | Défaut | Effet |
| --- | :---: | --- | --- |
| `entity` | oui | — | Nom de classe (`PascalCase`) |
| `table` | non | `snake_case` du nom | Nom de table |
| `uuid` | non | `true` | `UuidTrait` (convention) ; `false` pour une donnée technique ou éphémère |
| `status_label` | non | `Actif` | Libellé du statut (`StatusTrait`, actif à la création) |
| `menu` | non | libellé = nom, rôles admin | `MenuFrontendConfig` (VIEW, CREATE, EDIT, DELETE ; portée globale) |
| `fields[].type` | oui | — | `string`, `text`, `int` (SMALLINT), `bool`, `entity` (ManyToOne) |
| `fields[].required` | non | `false` | Colonne non nulle + `NotBlank` / `NotNull` |
| `fields[].reference` | non | `false` | Champ exposé dans le groupe `REFERENCE` (listes de choix) |
| `unique` | non | — | Contrainte unique en base + `UniqueEntity` |

Toujours générés : `TimestampableTrait`, `StatusTrait`, `#[ORM\HasLifecycleCallbacks]`, `#[Map]` entité ↔ DTO,
libellés `ColumnLabel`, contraintes de validation, `BaseRepository`.

## 4. Tests

| Type | Fichier | Ce qui est vérifié |
| --- | --- | --- |
| Unit | `tests/Unit/Tooling/GenerateEntityScriptTest.php` | Cinq fichiers en PHP valide, UUID par défaut et désactivable, pas d'écrasement, spécification invalide refusée |

Vérifié aussi à la livraison : un exemple généré passe PHPStan niveau 8 sans erreur.
