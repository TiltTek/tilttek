# Writing a store

The library keeps its state behind six interfaces; the in-memory implementations serve tests and trials, and
`tilttek/collections-bundle` provides those on Doctrine DBAL.

| Interface | Keeps | Must |
|---|---|---|
| `Store\CopyStore` | The copies, by identifier, and apart from them the key each was given under with the member it was given to | Write one copy per key even when two processes write it, the key and the copy in one atomic step; remove a key with its copy; erase the keys that gave a member a copy, even one now held by another; reassign a copy only from the owner named, marking it moved; take a copy back only from its member and if never moved; forget the copies of a source from a moment, unless moved; consume a copy only from its owner, moved or not; keep whether a copy is foil |
| `Store\CompletionStore` | The sets completed | Write a set once per member, and its foil set once apart |
| `Pack\OpeningStore` | The packs opened, by key | Write an opening once per key, the check and the write in one atomic step; record the copies of an opening added without them |
| `Dice\ChoiceStore` | The dice chosen | Keep one choice per member and number of sides |
| `Daily\DailyStore` | The calendar, by day | Keep one pick per day; read the picks between two days in order |
| `Loot\LootStore` | The drops, by activity | Write a drop once per activity even when two processes write it; count a member's drops on a day; forget the drops from a moment |

Every list is returned in a stable order: copies by moment then identifier, completions and openings by moment, choices
by number of sides, picks by day, drops by moment then activity.

The tests of the library hold one abstract test case per contract — `CopyStoreTestCase`, `CompletionStoreTestCase`,
`OpeningStoreTestCase`, `ChoiceStoreTestCase`, `DailyStoreTestCase`, `LootStoreTestCase` —: extend it with a method that
returns a fresh store, and your store passes the same checks as the library's.
