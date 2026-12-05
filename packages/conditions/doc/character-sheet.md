# Character sheets

`CharacterSheet\SheetConditions` counts a character's conditions on its sheet of `tilttek/character-sheet`. The
integration is optional: this package only suggests `tilttek/character-sheet`, and an application that wants the class
installs it.

```sh
composer require tilttek/character-sheet
```

## Computing a sheet with its conditions

`compute()` gives the sheet computed by its rules, with the difference the character's conditions make on each
attribute as its adjustment. The derived values and the pools then follow: weakened lowers `str`, so `str_mod`, and
what reads it, fall too.

```php
use Tilttek\Conditions\CharacterSheet\SheetConditions;

$sheetConditions = new SheetConditions($conditions);           // the Conditions service of the application

$conditions->apply('sheet-1', 'weakened', 2);                  // Modifier::add('str', -2, perValue: true)

$computed = $sheetConditions->compute('sheet-1', $sheets->get('sheet-1'), $rules);
$computed->attributes['str'];                                  // 10 instead of 14
$computed->value('str_mod');                                   // 0 instead of 2
```

The first argument is the identifier the conditions know the character by, often the sheet's own. Only the attributes
are adjusted here: a condition on a derived value does not change the pools computed.

## Every value with its conditions

`effective()` gives every value of the sheet once the conditions are counted, by the name a formula reads it — `level`,
the attributes, the derived values, `gear.<stat>` — and in the order of `ComputedSheet::values()`. Each is an
`Effect\StatValue` with the modifiers that made the difference, to show the player why:

- an attribute starts from the value kept on the sheet;
- any other value starts from the value computed with the attributes adjusted, so a condition on `defence` adds to a
  defence that already counts what the conditions did to `dex`.

```php
$conditions->apply('sheet-1', 'shielded');                     // Modifier::add('defence', 2)

$values = $sheetConditions->effective('sheet-1', $sheets->get('sheet-1'), $rules);
$values['defence']->value;                                     // 18
$values['defence']->contributions;                             // the modifier of shielded
```

## Bounds

The conditions and the sheet each keep their bounds:

- the conditions refuse a value beyond 1,000,000,000 either way with `InvalidCondition`, as `Conditions::effective()`
  does;
- the sheet refuses, with `InvalidSheet`, conditions that move an attribute by more than 1,000,000, or rules of another
  system;
- a formula that divides by zero or goes beyond its bounds throws `InvalidFormula`.

`SheetConditions` keeps no state between calls: one instance serves every request.
