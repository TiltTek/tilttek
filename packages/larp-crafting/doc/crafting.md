# Crafting on the field

## Before starting

`LarpCrafter::preview($holder, $recipe, $skills, $context, $times, $selection)` gives a `LarpPlan`: the plan of
`tilttek/crafting` — what each ingredient takes, what is missing —, the rules, the `Eligibility`, `minutes()` for the
whole craft and `isStartable()`. `startable($holder, $skills, $context)` lists the recipes the character may start once
now, here, in the order of the book.

## Starting

```php
$job = $crafter->start($character, 'iron-sword', $key, $skills, CraftingContext::onField('forge'), times: 2);
```

The key comes from the request — a form token, a UUID made by the client — and is 1 to 184 visible ASCII characters.

- **A recipe without time** is crafted at once by `Crafter::craft()` under `<key>/craft`: the ingredients are taken, the
  items given, and the `Job` comes back finished. `CraftStarted` then `CraftFinished` are dispatched.
- **A timed recipe** checks the rules and the items, then takes the ingredients in one atomic craft of the inventory
  under `<key>/start`: the tools are held, nothing is given yet. The `Job` is running, ready after the minutes of game
  time of every repetition. `CraftStarted` is dispatched.

A character has at most 20 crafts under way. The selection of `tilttek/crafting` chooses the items for an ingredient
asked by a tag.

## Collecting and interrupting

`collect($key)` finishes a craft whose game time has passed and gives its returns and outputs in a craft of the
inventory under `<key>/finish`, dated when it was ready; `CraftFinished` is dispatched by the request that gave them,
once they are given. Before that, it is refused with
the time it is ready at. `interrupt($key)` ends a craft under way: the ingredients are lost, nothing is given, and
`CraftInterrupted` is dispatched. `job($key)` reads a craft; `running($holder)` lists those under way, the earliest
ready first.

## After a cut

Every step can be asked again with the same key. A finished or interrupted craft is returned as it is, its items given
once. A start cut after the ingredients were taken finds the craft of the inventory under `<key>/start` and resumes
from it: nothing is taken twice, and the craft keeps the time it started. The same key asked for another holder, recipe
or number of repetitions is refused.

Every craft of the inventory ends with the suffix of its step — `/craft`, `/start` or `/finish` —, so that no key,
whatever its text, names the step of another craft: the key `k1/finish` of a craft without time is kept under
`k1/finish/craft`, and leaves the items of `k1` to be given. A step the inventory already recorded is taken only when it
is the step asked: a start that gave items, or a finish that gives other items, is refused with `LarpCraftRefused`
rather than taken as done.

Concurrent requests are settled by the versions of the job store: a start that loses the race returns the craft kept
first, a collect racing another gives the items once, and a collect racing an interruption gives nothing.
