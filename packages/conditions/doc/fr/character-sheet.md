<!-- phil-dev source-sha256=5aeddc2a8c29a2271a617c7e11d82d296c08b91848dbf690a13ae0f02c24ddd6 -->
# Fiches de personnage

`CharacterSheet\SheetConditions` compte les conditions d'un personnage sur sa fiche de `tilttek/character-sheet`.
L'intégration est facultative : ce paquet ne fait que suggérer `tilttek/character-sheet`, et une application qui veut la
classe l'installe.

```sh
composer require tilttek/character-sheet
```

## Calculer une fiche avec ses conditions

`compute()` donne la fiche calculée par ses règles, avec pour ajustement de chaque attribut l'écart qu'y font les
conditions du personnage. Les valeurs dérivées et les réserves suivent alors : affaibli baisse `str`, donc `str_mod`, et
ce qui le lit, baissent aussi.

```php
use Tilttek\Conditions\CharacterSheet\SheetConditions;

$sheetConditions = new SheetConditions($conditions);           // the Conditions service of the application

$conditions->apply('sheet-1', 'weakened', 2);                  // Modifier::add('str', -2, perValue: true)

$computed = $sheetConditions->compute('sheet-1', $sheets->get('sheet-1'), $rules);
$computed->attributes['str'];                                  // 10 instead of 14
$computed->value('str_mod');                                   // 0 instead of 2
```

Le premier argument est l'identifiant sous lequel les conditions connaissent le personnage, souvent celui de la fiche.
Seuls les attributs sont ajustés ici : une condition sur une valeur dérivée ne change pas les réserves calculées.

## Chaque valeur avec ses conditions

`effective()` donne chaque valeur de la fiche une fois les conditions comptées, sous le nom qu'une formule lit —
`level`, les attributs, les valeurs dérivées, `gear.<stat>` — et dans l'ordre de `ComputedSheet::values()`. Chacune est
un `Effect\StatValue` avec les modificateurs qui ont fait la différence, pour montrer au joueur pourquoi :

- un attribut part de la valeur gardée sur la fiche ;
- toute autre valeur part de la valeur calculée avec les attributs ajustés : une condition sur `defence` s'ajoute à une
  défense qui compte déjà ce que les conditions ont fait à `dex`.

```php
$conditions->apply('sheet-1', 'shielded');                     // Modifier::add('defence', 2)

$values = $sheetConditions->effective('sheet-1', $sheets->get('sheet-1'), $rules);
$values['defence']->value;                                     // 18
$values['defence']->contributions;                             // the modifier of shielded
```

## Bornes

Les conditions et la fiche gardent chacune leurs bornes :

- les conditions refusent une valeur au-delà de 1 000 000 000 dans un sens ou dans l'autre avec `InvalidCondition`,
  comme `Conditions::effective()` ;
- la fiche refuse, avec `InvalidSheet`, des conditions qui déplacent un attribut de plus de 1 000 000, ou les règles
  d'un autre système ;
- une formule qui divise par zéro ou sort de ses bornes lève `InvalidFormula`.

`SheetConditions` ne garde aucun état entre les appels : une seule instance sert toutes les requêtes.
