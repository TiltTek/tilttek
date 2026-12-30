<!-- phil-dev source-sha256=6cacf956e09e6aab48aac9cf9a8afabb5db0a3489af7da2a2a83fbfdbe44bab3 -->
# Feuilles

## Une feuille

Une `CharacterSheet` est un personnage gardé par son propriétaire, hors de toute campagne :

| Valeur | Bornes |
|---|---|
| `id`, `owner` | des identifiants : 1 à 128 lettres, chiffres, `_`, `.`, `:` ou `-`, commençant par une lettre ; jamais un nom ni une adresse |
| `system` | la clé de son système de jeu dans `tilttek/rpg-systems` |
| `name` | 1 à 120 caractères, sans caractères de contrôle ni espaces autour |
| `attributes` | la valeur de chaque attribut du système, par clé, jusqu'à 64, chacune de -1 000 000 à 1 000 000 |
| `level` | 1 jusqu'au niveau le plus haut des règles, 1 000 au plus |
| `items` | jusqu'à 500 `Item`, chaque identifiant une fois, dans l'ordre donné |
| `spent` | les charges dépensées de chaque réserve, par clé ; une réserve sans charge dépensée est omise |
| `campaigns` | les champs de chaque campagne jointe, par identifiant de campagne, jusqu'à 32 campagnes |
| `version` | sa version dans le magasin, 0 pour une nouvelle feuille |

Une feuille est une valeur immuable dont la forme est vérifiée. `CharacterSheets` la vérifie contre les règles de son
système : une valeur pour chaque attribut du système et pour aucun autre, chacune dans les bornes de l'attribut, et le
niveau dans les règles. Un attribut sans bornes dans son système prend n'importe quelle valeur de l'intervalle de la
feuille.

`CharacterSheet::sameAs()` dit si deux feuilles tiennent les mêmes valeurs, leur version mise à part, chacune du même
type : un champ `"1"` n'est pas le champ `1`.

## Les règles d'un système

`SheetRules` dit comment se calculent les feuilles d'un système :

```php
$rules = new SheetRules($system, [
    'str_mod' => '(str - 10) / 2',
    'defence' => '10 + dex_mod + gear.armour',
    'dex_mod' => '(dex - 10) / 2',
    'hit_points' => 'max(1, (8 + (con - 10) / 2) * level)',
    'ki' => 'level',
], pools: ['hit_points', 'ki'], maxLevel: 20);
```

- **Les valeurs dérivées**, jusqu'à 200, chacune une [formule](formulas.md) par clé. Une clé compte 1 à 64 lettres
  minuscules, chiffres ou `_`, ne commence pas par un chiffre, et n'est jamais `level`, `gear`, une fonction ni un
  attribut du système. Une formule lit `level`, les attributs du système, les autres valeurs dérivées et
  `gear.<stat>` ; tout autre nom est refusé quand les règles sont construites. Les règles ordonnent les formules pour
  que chacune vienne après celles qu'elle lit, dans l'ordre donné par ailleurs — `defence` ci-dessus est calculée après
  `dex_mod` —, et refusent des formules qui se lisent l'une l'autre en boucle.
- **Les réserves**, jusqu'à 32 : les valeurs dérivées où un personnage puise des charges.
- **Le niveau le plus haut**, de 1 à 1 000 ; 20 quand il n'est pas donné.

Un système dont un attribut se nomme `level` ou commence par `gear.` ne peut pas avoir de règles : les formules lisent
autrement ces noms. Un attribut dont une formule ne peut pas nommer la clé — `1st`, `two-handed` — est tenu par la
feuille et borné par le système, mais aucune formule ne le lit.

`Rules\StaticRuleBook` donne les règles d'une liste fixe de systèmes, une chacun.

## Équipement

Un `Item` a un identifiant sur sa feuille, un nom de 1 à 120 caractères, une quantité de 1 à 10 000, un indicateur
d'équipement, et ce qu'il donne à jusqu'à 16 statistiques tant qu'il est équipé, de -1 000 à 1 000 chacune. Une
statistique est une clé comme celle d'une valeur dérivée, lue par les formules sous la forme `gear.<stat>`. Ce qu'un
objet donne compte une fois, quelle que soit sa quantité, et seulement tant qu'il est équipé. Une statistique qu'une
formule lit et qu'aucun objet équipé ne donne compte pour 0.

`CharacterSheets::putItem()` ajoute un objet à la fin, ou remplace l'objet de son identifiant là où il se trouve ;
`equip()` l'équipe ou le retire ; `removeItem()` l'enlève.

## Charges

Une réserve est une valeur dérivée : son maximum est la valeur de sa formule — `level`, `max(1, (8 + con_mod) * level)`
—, recalculée à chaque fois. `spend()` dépense 1 à 1 000 charges à la fois, refusé au-delà de ce qui reste ; `restore()`
en rend 1 à 1 000, ou toutes celles qui sont dépensées quand aucun nombre n'est donné. Un personnage qui perd un niveau
garde ce qu'il a dépensé : une réserve n'a jamais moins de 0 charge restante.

## Campagnes

Une feuille rejoint jusqu'à 32 campagnes avec `join()`. Chaque campagne garde sur la feuille jusqu'à 64 champs propres,
fixés avec `setField()` : une clé comme celle d'une valeur dérivée, et un texte d'au plus 2 000 caractères avec des
sauts de ligne, un nombre entier de -1 000 000 000 à 1 000 000 000, ou un booléen ; null efface le champ. `leave()`
retire la feuille d'une campagne et efface les champs de cette campagne. Un champ d'une campagne que la feuille n'a pas
rejointe est refusé.

## Calculer une feuille

`CharacterSheets::compute()` — ou `SheetCalculator::compute()` avec une feuille et ses règles — donne une
`View\ComputedSheet` : le niveau, les attributs, ce que donnent les objets équipés par statistique, les valeurs dérivées
dans l'ordre des règles, et chaque réserve sous forme de `View\Pool` — son maximum, ce qui est dépensé, ce qui reste.

Les ajustements s'ajoutent aux attributs avant que quoi que ce soit en soit dérivé : ce qu'un état, un sort ou une
malédiction change pour un temps, gardé ailleurs. Un ajustement vise un attribut que la feuille tient, de -1 000 000 à
1 000 000.

```php
$sheets->compute('sheet-1', ['str' => -4])->value('str_mod');
```

## Lire une feuille depuis d'autres outils

`ComputedSheet::values()` donne chaque valeur par le nom sous lequel une formule la lit — `level`, les attributs, les
valeurs dérivées et `gear.<stat>` —, les statistiques que prennent les autres outils. Quatre classes des autres paquets
le font pour vous :

| Pour | Employer | Sa page |
|---|---|---|
| Compter les états d'un personnage sur sa feuille | `SheetConditions` de `tilttek/conditions` | [Feuilles de personnage](https://github.com/TiltTek/conditions/blob/main/doc/fr/character-sheet.md) |
| Lire sur sa feuille ce qu'un personnage peut porter | `SheetCapacity` de `tilttek/inventory` | [Feuilles de personnage](https://github.com/TiltTek/inventory/blob/main/doc/fr/character-sheet.md) |
| Compter l'équipement d'un inventaire sur une feuille | `SheetGear` de `tilttek/inventory` | [Feuilles de personnage](https://github.com/TiltTek/inventory/blob/main/doc/fr/character-sheet.md) |
| Faire une feuille d'un personnage tiré au hasard | `SheetFiller` de `tilttek/random-character` | [Feuilles de personnage](https://github.com/TiltTek/random-character/blob/main/doc/fr/character-sheet.md) |

```php
$sheet = $sheets->get('sheet-1');

// The derived values follow what the conditions change on the attributes; effective() also gives the modifiers.
new SheetConditions($conditions)->compute('sheet-1', $sheet, $rules)->value('defence');
new SheetConditions($conditions)->effective('sheet-1', $sheet, $rules)['defence'];

// The sheet with the equipment of the inventory, to compute and never to keep.
new SheetGear(['mail' => ['armour' => 5]])->onto($sheet, $carrier, $inventories->items($inventory));

// The attributes that the creation rules do not fill come from the defaults.
new SheetFiller($sheets)->create($character, 'sheet-2', 'member-1', defaults: ['luck' => 0]);
```

Un outil sans une telle classe passe par les ajustements de `compute()`, décrits plus haut : la différence qu'il fait
sur chaque attribut, jamais la valeur finale.
