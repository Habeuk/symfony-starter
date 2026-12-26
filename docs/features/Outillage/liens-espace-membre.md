# `Outillage` — Liens vers l'espace membre (`member_url`)

| | |
| --- | --- |
| **Domaine** | `Outillage` |
| **Statut** | Livré |
| **Version** | 1.0 |
| **Date** | 26/12/2026 |

## 1. Objectif

Depuis une page Twig (site public), pointer vers une page de l'application front (espace membre) sans écrire
l'adresse du front en dur.

## 2. Utilisation

```twig
<a href="{{ member_url('/app/login', {redirect: app.request.uri}) }}">Se connecter</a>
<a href="{{ member_url('/app/register') }}">Créer un compte</a>
```

- Base : paramètre `frontend_url` (variable `FRONTEND_URL`, défaut `http://localhost:5173`).
- Pas de double barre oblique, paramètres encodés ; les valeurs nulles ou vides sont ignorées.
- Code : `src/Twig/MemberAreaExtension.php`.

## 3. Tests

| Type | Fichier | Ce qui est vérifié |
| --- | --- | --- |
| Unit | `tests/Unit/Twig/MemberAreaExtensionTest.php` | URL absolue, barres obliques, encodage, valeurs vides ignorées |
