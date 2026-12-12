# Levels and foil copies

## Sets redone at levels

A set may declare levels, five at most, as the badges of a game on Steam: once a member owns every item of it, they
may give up one copy of each to reach level 1, then collect the set again for level 2, and so on. Giving the copies up
is always the member's decision: the site offers it, never does it on its own.

```php
new ItemSet('crew', Texts::of('The crew'), levels: [
    new SetLevel(1, [new Reward('points', 'xp', 10)]),
    new SetLevel(2),
    new SetLevel(3, [new Reward('badge', 'crew-veteran')]),
], version: 1);
```

In a catalog read from plain values, `levels` is a list with the rewards of each level, from level 1 on:
`levels: [[{kind: points, code: xp, amount: 10}], [], [{kind: badge, code: crew-veteran}]]`. A set redone at levels has
a code of at most 52 bytes.

The levels are kept by `tilttek/sets`, the code the sets of badges and of collections share. `Level\SetLevels` defines
each set redone in `tilttek/sets` under its code prefixed by `collections.` — `collections.crew` —, so that it never
meets a set of badges, with one tier per level, `level-1` to `level-5`, and no reward of its own: the first completion
of the set stays told by the `CollectionObserver`, with the set's rewards.

```php
$levels = new SetLevels($collections, $sets); // $sets: a Tilttek\Sets\Sets
$levels->define();                            // once the catalog changed; a changed set takes a new version
$levels->level($member, 'crew');              // 0 before the first level
$levels->redo($member, 'crew', 1);            // gives up one copy of each item, records level 1
```

`redo(member, set, level)` gives up a plain copy before a foil one, the oldest first, and records the level, whose
`TierReached` event of `tilttek/sets` carries its rewards; the application grants them in its handler, as for badges.
Asking again for a level reached gives up nothing. A level that is not the next one, a set without levels or a member
missing an item is refused with `CollectionRefused`, before any copy is given up. Run it in a transaction of the store
when the member may redo the same set twice at the same moment: every copy is checked before any is removed, but two
calls at once could each remove a copy.

The version of the set, `version` in the catalog, is the version `tilttek/sets` keeps: a set whose items or levels
change takes a new one, or `define()` throws `DefinitionConflict`.

## Foil copies

A copy may be foil: a rare variant of its item that counts as the item everywhere — the album, the set, a trade — and
also towards the set's foil set, completed once the member owns a foil copy of every item. The foil set is told apart
by the observer, `SetCompleted::rewards()` giving the `foilRewards` the set declares (`foil_rewards` in the catalog).

A pack publishes the chance, in ten-thousandths, that each copy it gives is foil: `foil_chance: 100` is one in a
hundred, and `Packs::foilChance(pack)` gives it from 0 to 1. Whether each copy is foil is drawn from the same seeds as
the items, in a stream of its own — `Xoshiro256StarStar` seeded by the HMAC-SHA256, under the seed, of the client seed,
a line feed, the key, a line feed and `foil` —: the items an opening draws never depend on the foil chance, and
`Packs::foils(opening)` replays the foils of an opening.

An application gives a foil copy of its own with `grant(..., foil: true)`. The album counts the foil copies of each item
in `Holding::$foils`, and `SetProgress::$foilCompletedOnce` tells whether the foil set was completed.
