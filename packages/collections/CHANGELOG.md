# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/collections` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.5.0-alpha.

### Added

- `Collections::composition()`, `SetComposition` and `Collections::grantComposition()`: what a set holds when it is
  sold, kept with the order and given later, whatever the set holds since. `grantSet()`, called again under the same key
  once the set grew, gave the new item too.

### Changed

- Accepts `tilttek/activity` 0.2, the minor version its main branch opens, as well as 0.1.

## 0.4.2-alpha - 2026-12-29

### Changed

- Requires `tilttek/sets` 0.4, the minor version released with it, and no earlier one.

## 0.4.1-alpha - 2026-12-26

### Fixed

- A day whose item changes once a member claimed it no longer stops the projection of the item of the day: the member
  keeps the copy they have, where `Daily::claim()` threw `CollectionRefused` and no member after them received anything.
  A rebuild no longer stops on an item of the day traded away whose day gives another item now.
- A rebuild of the loot no longer stops on a traded copy when the catalog or the rules changed since: the drop keeps the
  item it gave.

### Security

- The documentation says to reveal only a salt that serves the loot and nothing else, never one that contains a secret
  of the application.

## 0.4.0-alpha - 2026-12-22

### Security

- A copy no longer carries the key it was given under, and its identifier is drawn at random (`Copy::newId()`) instead
  of deriving from that key: the member who receives a copy in a trade, and their export, can no longer find out who had
  it first. The key is kept apart with the member it was given to, exported to them alone (`claims`) and erased with
  them.

### Changed

- `Copy::$key` and `Copy::idFor()` are removed. `Store\CopyStore`: `add($copy, $key)`, `takeBack($key, $member)`,
  `given($key)` and `claimsOf($member)`; `eraseOwner()` also erases the keys of the copies the member traded away.
- `Collections::grant()` accepts the identifier of the copy, drawn beforehand.

## 0.3.0-alpha - 2026-12-15

### Changed

- `Store\CopyStore::consume()` and `Store\CompletionStore` keeping the foil set apart: a store written for 0.2
  implements `consume()` and keeps a completion per set, member and foil or not.
- `tilttek/sets` is now required, for the sets redone at levels.

### Added

- Sets redone at levels (SX14, v1-134, cl-v1-119): `SetLevel`, `ItemSet::$levels` and `$version`, five levels at
  most; `Level\SetLevels` defines them in `tilttek/sets` under `collections.<code>`, tells each level by its
  `TierReached` with its rewards, and redoes a set by giving up one copy of every item, the member's decision;
  `Collections::consume()`.
- Foil copies (SX13, v1-134): `Copy::$foil`, `grant(..., foil: true)`; `Pack::$foilChance` in ten-thousandths, drawn
  from the opening's seeds in a stream of its own, so that the items drawn never change, `Packs::foilChance()` and
  `Packs::foils()`; the foil set completed once apart, `SetCompletion::$foil`, `ItemSet::$foilRewards`,
  `SetCompleted::rewards()`; `Holding::$foils` and `SetProgress::$foilCompletedOnce` in the album.
- The loot of the activity (HD19): `Loot\LootRule`, a published chance per verb pattern in ten-thousandths;
  `Loot\ActivityLoot`, capped per member and day, its draw seeded by the HMAC-SHA256 of the activity's key under a
  salt whose commitment the site publishes, `verify()`; `Loot\LootDrop`, `Loot\LootStore`,
  `Loot\InMemoryLootStore`, `Loot\LootProjection`; `Source::Loot`; `MemberData` exports and erases the drops,
  `Erasure::$drops`.
- `CatalogReader` reads `levels`, `foil_rewards` and `version` of a set and `foil_chance` of a pack.

## 0.2.0-alpha - 2026-11-14

### Changed

- `Pack\OpeningStore::complete()`: a store records the copies of an opening added without them; a store written for
  0.1 implements it.
- `Packs::open()` reserves the key, by adding the opening with no copies, before it gives any copy: an opening that
  loses the race for its key to another at the same moment returns the winner's opening only complete — giving, under
  the same keys, the copies the winner had not given yet — or is refused when the winner came from another client seed.
  The same opening opened again gives the copies of one whose giving was interrupted.

### Added

- `PackOpening::withCopies()`.

## 0.1.0-alpha - 2026-11-11

### Added

- `Names`, `Texts`, `Rarity`, `CollectibleDie` and `Reward`: codes of rarities, items, sets, packs and reward kinds;
  texts by locale read with the language and English as fallbacks; rarities weighing 1 to 10^6; the sides, colour and
  material of a die; rewards declared, never executed.
- `Item`, `SetKind`, `ItemSet` and `Pack`: items with a translated name and description, an image, a rarity, up to 20
  sets, bound or tradable, and the die they are; sets given item by item, on arrival, for points or paid, with up to 20
  rewards; packs of 1 to 50 items drawn from some sets with weights of their own.
- `Catalog`, `CatalogReader`, `CatalogProvider`, `FixedCatalog`, `WritableCatalog` and `DefinitionKind`: the catalog
  from plain values, unknown keys refused, every reference checked — an item's rarity and sets, a pack's sets and
  weights —, a set allowed to hold no item yet, provided fixed or edited one definition at a time.
- `Odds`: the published chance of each rarity and item of a draw, and the draw itself — a rarity by weight, then an
  item of that rarity — from an injected randomizer.
- `CollectionKey`, `Source`, `Copy` and `CopyMove`: copies identified by the key they were given under, so that a key
  gives one copy, with their source, moment, binding and whether they changed hands; keys the library derives carry
  `#`, which application keys cannot.
- `CopyStore`, `CompletionStore`, `Pack\OpeningStore`, `Dice\ChoiceStore` and `Daily\DailyStore`, with their in-memory
  implementations: copies written once per identifier, reassigned from their owner only, taken back unless traded,
  forgotten by source from a moment; sets completed once per member; packs opened by key; dice chosen per member and
  number of sides; the calendar by day. The implementations in memory empty themselves with `reset()`, for a
  long-running process.
- `Collections`, `Album`, `Holding`, `SetProgress`, `SetCompletion`, `SetCompleted` and `CollectionObserver`: copies
  given under a key — one item, a set whole, every base set on arrival —, a key that gave something else refused,
  moves of a trade all or nothing, copies taken back, the album with doubles and the progress of each set, and a set
  completed for the first time told with its rewards.
- `Pack\Packs`, `Pack\PendingOpening`, `Pack\PackOpening`, `Pack\SeedSource` and `Pack\SecureSeeds`: packs committed
  with a secret seed of 16 to 64 bytes from the source, its commitment shown, then opened once per key with the
  client seed of 1 to 256 bytes the member gives afterwards, `Xoshiro256StarStar` seeded by the HMAC-SHA256 of the
  client seed and the key under the seed, both seeds and the commitment kept, and the opening replayed to verify it.
- `Daily\DateRule`, `Daily\FixedDate`, `Daily\Days`, `Daily\PickOrigin`, `Daily\DailyPick` and `Daily\DailyCalendar`:
  the item of a day kept, else put forward by the first rule that speaks of it — fixed dates every year or once, rules
  of the application's own —, else drawn by rarity from the day and a salt; the calendar generated ahead up to 3,660
  days, chosen days kept, and released.
- `Daily\Daily` and `Daily\DailyProjection`: the item of the day claimed once per member and day in the calendar's
  timezone, by a projection of `tilttek/activity` on the verbs the site names, taken back when its activity is
  cancelled, forgotten before a rebuild unless traded.
- `Dice\DiceShelf` and `Dice\DieChoice`: the dice a member owns, the one they choose for each number of sides, and the
  plain dice again once it is traded away.
- `MemberData` and `Erasure`: the export of a member's copies, completed sets, opened packs and chosen dice, and their
  erasure.
- `CollectionsException`, implemented by `InvalidCollection`, `NotFound` and `CollectionRefused`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
