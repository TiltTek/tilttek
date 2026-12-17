# Odds and tiers

What a buyer or a game master is shown before anything is rolled: the chance of each object of a table, the chance
that the same object comes back over several rolls, and the tiers bonus rolls may reach.

## The chances of a table

`TableOdds::of($table)` lists the objects of a table, each with the faces that give it out of the sides of the die,
as `ObjectOdds`: `name`, `faces`, `sides` and `chance()`, from 0 to 1. Entries of the same name are one object,
whatever their keys and faces: a buyer reads the name on the receipt, so four faces named `Potion` are a potion on 4
faces in 6.

## The same object twice

`TableOdds::repeatChance($draws)` is the chance, from 0 to 1, that at least two of `$draws` independent rolls of the
table give the same object: the birthday problem, which a buyer underestimates. Each face of a d6 is as likely as any
other, yet when four faces give a potion, two chests give the same object 18 times in 36, once in two:

```php
$odds = TableOdds::of($chest);   // Potion on 4 faces, Key on 1, Gem on 1
$odds->repeatChance(2);          // 0.5
$odds->repeatChance(4);          // 1.0: four rolls, three objects
```

One roll never repeats, and more rolls than objects always do. It takes 1 to 1000 rolls; `InvalidLoot` refuses any
other number. The chance is computed object by object, without a factorial, in at most a million steps for a table of
a thousand objects.

## Before buying boxes

`BoxOdds::of($box, $boxes)` is what a product page shows before a purchase of 1 to 100 boxes: each table of the box
once, as a `TableRepeat` — its `odds`, the `draws` of it the purchase makes, the table's rolls in a box times the
boxes, and the `chance` of a repeat among them —, in the order of its first roll. `anyRepeat()` is the chance that at
least one table repeats, the tables rolled independently.

```php
$odds = BoxOdds::of($catalog->box('starter'), boxes: 3);

foreach ($odds->tables as $table) {
    printf("%s, rolled %d times: %.1f %% of a repeat\n", $table->odds->table->name, $table->draws, 100 * $table->chance);
}
```

A repeat is counted within a table: two tables that both give a potion are two potions to the buyer. A box whose
tables come back, `[rings, rings]`, rolls `rings` twice per box.

## Tiers raised by bonus rolls

A table read as a ladder orders its entries by tier, the lowest on face 1 and the highest on the last face.
`BonusRolls` describes the rolls that raise it: `count`, 0 to 20 bonus rolls, of a die of `sides`, 2 to 1000, each
succeeding on `succeedsFrom` or more — 1 is a bonus always won. After the table's own roll, each success raises the face
by one, never past the last.

```php
$bonus = new BonusRolls(count: 2, sides: 6, succeedsFrom: 5);
$climb = $bonus->climb($tiers, face: 3, bonusFaces: [6, 2]);

$climb->initial()->name;   // the tier of face 3, what the table gave
$climb->successes;         // 1
$climb->final()->name;     // the tier of face 4, what the bonus raised it to
$climb->lost();            // 0: no success went past the last tier
```

`climb()` keeps the first tier and the bonuses apart, so that a game master sees what the table gave and what the
bonuses added: `initialFace`, `bonusFaces`, `successes`, `finalFace`, `raised()` and `lost()`, the successes that
found no tier left above. It refuses a face the table does not have, a number of bonus faces other than `count`, and
a bonus face the bonus die does not have.

`odds($table)` gives, before anything is rolled, the chance of each final face, from face 1 to the last, the table's
own die fair: the last face gathers every climb that would have gone past it. `succeeds($face)` and
`successChance()` say what one bonus roll does.

The bonus dice are rolled by the application — physical dice, or `tilttek/dice` — and given to `climb()` as they fell.
