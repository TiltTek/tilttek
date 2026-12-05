# Character sheets

`CharacterSheet\SheetGear` shows the sheet of `tilttek/character-sheet` what its carrier has equipped in an inventory,
as items that give to the stats its formulas read as `gear.<stat>`. The integration is optional: this package only
suggests `tilttek/character-sheet`, and an application that wants the class installs it.

```sh
composer require tilttek/character-sheet
```

## What each item gives

An inventory item says nothing of the stats of a system: the application gives `SheetGear` what each item gives while
equipped, by the key of the item in the inventory then by stat.

```php
use Tilttek\Inventory\CharacterSheet\SheetGear;

$gear = new SheetGear([
    'mail' => ['armour' => 5, 'stealth' => -1],
    'boots' => ['stealth' => 1],
]);
```

The bonuses of an item keep the bounds of a sheet item — 16 stats at most, each -1,000 to 1,000, under keys of lowercase
letters, digits and `_` — and the key of the item must make an identifier once `inventory.` comes before it; otherwise
the constructor throws `InvalidSheet`. A key moved apart under a new one — `arrows.bo` — needs its own entry.

## Putting the gear onto a sheet

`onto()` gives the sheet with a sheet item for each item the carrier has equipped directly, after the items of the
sheet's own. The sheet computed then counts the gear of the inventory:

```php
use Tilttek\CharacterSheet\SheetCalculator;

$sheet = $gear->onto($sheets->get('sheet-1'), $ada, $inventories->items($inventory));
new SheetCalculator()->compute($sheet, $rules)->value('defence');   // the chain mail of the inventory counted
```

- Only an item equipped on the carrier counts: the items of other carriers, of the stash and inside containers do not,
  nor an item whose key has no bonuses.
- Each becomes the sheet item `inventory.` then its key, equipped, with its name and its quantity up to 10,000, the most
  a sheet item holds. What it gives counts once, whatever its quantity.
- The items an earlier call put on the sheet, those under `inventory.`, are replaced: calling `onto()` again on the
  sheet it gave counts the gear once.
- A name that a sheet item refuses — one with a zero-width space, which an inventory takes — throws `InvalidSheet`, as
  does a sheet that would hold more than 500 items.

The sheet given is to compute, never to keep: the items stay in the inventory, which remains the one place they are
moved and equipped. `items()` gives the sheet items alone, for an application that builds the sheet itself.

`SheetGear` keeps no state between calls: one instance serves every request.
