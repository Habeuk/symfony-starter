# `Recherche` — Recherche insensible à la casse et aux accents

| | |
| --- | --- |
| **Domaine** | `Recherche` |
| **Statut** | Livré |
| **Version** | 1.0 |
| **Date** | 26/12/2026 |
| **Références** | Lot 6 de la remontée Habeuk Agro → starter |

## 1. Objectif

Qu'une saisie « helene », « Hélène » ou « HELENE » trouve les mêmes résultats, sans extension PostgreSQL à installer.

## 2. Périmètre

### Inclus

- `App\Service\Search\SearchText` : normalisation des saisies et motifs `LIKE`.
- Fonction DQL `UNACCENT_LOWER(texte)` (`App\Doctrine\Dql\UnaccentLower`), déclarée dans `config/packages/doctrine.yaml`.
- Appliquée aux deux recherches du starter : liste d'administration des comptes (`?q=`) et journal d'activité (`?q=`).

### Exclu

- Recherche plein texte (pertinence, racines des mots) : `tsvector` ou moteur dédié, à décider par projet.
- La recherche générique du bundle (`BaseRepository`), qui n'est pas modifiée.

## 3. Règles

1. `SearchText::normalize()` : minuscules, accents retirés (table `SearchText::ACCENTS`), espaces multiples réduits, bords coupés.
2. Côté SQL, `UNACCENT_LOWER(col)` produit `TRANSLATE(LOWER(col), '<accentués>', '<sans accent>')` avec **la même table** :
   la saisie normalisée et la colonne transformée sont comparables.
3. `SearchText::containsPattern()` / `prefixPattern()` échappent `%`, `_` et `\` : une saisie « 100% » cherche le texte « 100% ».
4. Pas d'extension `unaccent` : la table couvre les lettres latines accentuées courantes (à compléter dans `ACCENTS`
   si un projet en a besoin ; chaque entrée = un caractère → un caractère).

## 4. Modèle de données

Aucun changement.

## 5. Utilisation

```php
use App\Service\Search\SearchText;

$text = SearchText::normalize($saisie);
if ($text !== '') {
  $qb->andWhere('UNACCENT_LOWER(a.title) LIKE :a_search OR UNACCENT_LOWER(a.body) LIKE :a_search')
    ->setParameter('a_search', SearchText::containsPattern($text));
}
```

**Performance** : la fonction s'applique à chaque ligne (pas d'index utilisable). Suffisant pour des listes
d'administration ; pour une recherche publique sur un gros volume, prévoir un index d'expression sur
`TRANSLATE(LOWER(col), …)` ou une colonne normalisée.

## 6. Sécurité

- Les deux listes de caractères sont des constantes écrites en littéraux SQL échappés (`UnaccentLower::literal()`),
  sans passer par la connexion ; la saisie de l'utilisateur reste un paramètre lié.

## 7. Tests

| Type | Fichier | Ce qui est vérifié |
| --- | --- | --- |
| Unit | `tests/Unit/Search/SearchTextTest.php` | Normalisation, échappement des motifs, tables de même longueur, littéral SQL |
| Integration | `tests/Integration/User/UserAdminQueryTest.php` | `TRANSLATE(LOWER(` dans la requête des comptes, saisie accentuée normalisée |
| Integration | `tests/Integration/Audit/AuditLogQueryTest.php` | `TRANSLATE(LOWER(` dans la requête du journal |

**Non couvert automatiquement** (pas de base de test) : l'exécution réelle de `TRANSLATE` par PostgreSQL.
