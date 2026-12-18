<!-- phil-dev source-sha256=7fedfbef73069ddcedc31b8d66d5a70f59c8f3301940c834427550073debb4e9 -->
# Gabarits de fiche

Chaque jeu déclare sa fiche : des sections, dans l'ordre où elles s'impriment, chacune avec ses champs. Un gabarit est
identifié par le jeu et une version ; changer les champs donne une nouvelle version, et les personnages y passent comme
l'explique [Personnages](characters.md).

## Champs

| Type | Construit par | Valeur | Bornes |
|---|---|---|---|
| Une ligne de texte | `Field::text($key, $label, $maxLength = 200)` | `string`, une ligne, non vide | 1 à 100 000 caractères |
| Un texte long | `Field::longText($key, $label, $maxLength = 10_000)` | `string`, plusieurs lignes, non vide | 1 à 100 000 caractères |
| Un nombre entier | `Field::number($key, $label, $min = 0, $max = 1_000_000_000)` | `int` de `$min` à `$max` | à moins d'un milliard de zéro |
| Un choix | `Field::choice($key, $label, $options)` | `string`, une des options | 1 à 100 options |
| Des choix | `Field::choices($key, $label, $options)` | `list<string>`, chaque option une fois | 1 à 100 options |
| Oui ou non | `Field::yesNo($key, $label)` | `bool` | — |
| Une liste de lignes | `Field::list($key, $label, $maxItems = 20, $maxLength = 200)` | `list<string>`, lignes non vides | 1 à 500 lignes |

- Une clé compte 1 à 64 lettres ASCII, chiffres, `.`, `_` ou `-`, et commence par une lettre ou un chiffre ; un
  libellé est une ligne de 1 à 200 caractères ; une option, une ligne de 1 à 100 caractères, chacune une fois.
- Un champ est facultatif et lu par le joueur, à moins que `required()` ou `forTeam()` dise le contraire.
  `withVisibility()` et `withLabel()` changent le reste ; chacune donne un nouveau champ.
- `accept()` vérifie une valeur et donne sa forme canonique : les choix d'un champ à choix multiples reviennent dans
  l'ordre des options. Une valeur n'est jamais vide : un champ sans valeur est laissé hors de la fiche.

## Sections et gabarits

```php
$template = SheetTemplate::of(
    'passes',                                              // the game
    2,                                                     // the version, 1 to 1 000 000
    Section::of('identity', 'Identity', Field::choice('faction', 'Faction', ['North', 'South'])->required()),
    Section::of('team', 'For the team', Field::longText('casting', 'Casting notes')->forTeam()),
);

$template->field('faction');                               // UnknownField for a key it does not declare
$template->fields();                                       // in the order they are printed
$template->isSameAs($other);                               // same game, same version
```

Un gabarit tient 1 à 50 sections, chacune d'au moins un champ, et 300 champs au plus ; une clé de section et une clé
de champ viennent une fois chacune. Les données sensibles d'un joueur — son régime, sa santé — n'ont pas de champ ici :
elles restent dans les paquets qui les chiffrent, et se joignent au personnage par son identifiant.
