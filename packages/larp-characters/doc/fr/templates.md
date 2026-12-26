<!-- phil-dev source-sha256=e21e8fc002c2c78307e48388f73d1edb1ad86356f233cde101bb972ca0efab10 -->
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

## Des choix qui en exigent un autre

Un choix peut en exiger un autre : tel sort demande telle classe. `withRequirements()` donne le gabarit avec ses
exigences, à la place de celles qu'il avait, 1 000 au plus :

```php
$template = $template->withRequirements(
    Requirement::of('spells', 'Fireball', 'class', 'Mage', 'Sorcerer'),   // Fireball: a mage or a sorcerer
    Requirement::of('spells', 'Inferno', 'spells', 'Fireball'),           // Inferno: with Fireball
);
```

`Requirement::of($field, $option, $needs, ...$options)` dit que `$option` ne se tient dans `$field` qu'avec une des
`$options` dans `$needs`. Les deux champs sont à choix, unique ou multiples ; dans un même champ à choix multiples, une
option peut en exiger une autre. Plusieurs exigences d'une même option doivent toutes être respectées.

Le gabarit refuse une exigence qui nomme un champ ou une option qu'il ne déclare pas. Un personnage est vérifié à chaque
écriture, comme l'expliquent les [Personnages](characters.md). Ajouter une exigence fait une nouvelle version du
gabarit, comme changer un champ : les personnages déjà gardés peuvent ne pas la respecter.

Un refus nomme les deux champs. Quand le champ exigé est celui de l'équipe, ne montrez le refus qu'à l'équipe.
