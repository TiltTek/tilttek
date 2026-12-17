# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/larp-crafting` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.0-alpha: the inventory keeps a craft without time under `<key>/craft`, no longer under the key
itself.

### Security

- A key could name the step of another craft: a craft without time under `k1/finish` took the place of the finish of
  the timed craft `k1`, which was then marked finished while its items were never given, the refusal of the inventory
  passing unseen. Every craft of the inventory now ends with the suffix of its step — `<key>/craft`, `<key>/start`,
  `<key>/finish` —; a step the inventory already recorded is taken only when it is the step asked, a start that gave
  items or a finish that gives other items being refused with `LarpCraftRefused`; and `CraftFinished` of a timed craft
  is dispatched by the request that gave its items, once they are given (audit T-61).

### Changed

- A craft without time is applied to the inventory under `<key>/craft`; its `Crafted` event of `tilttek/crafting`
  carries that key. An inventory that kept such crafts under the key alone crafts them again if they are asked anew
  after a cut.

## 0.1.0-alpha - 2026-12-08

### Added

- `LarpRecipe` and `SkillRequirement`: the rules of the game for a recipe, up to 8 skills at a level of 1 to 20, a
  workshop, 0 to 1 440 minutes of game time per repetition and a `CraftingWindow` — on the field by default, between
  two games, or both.
- `LarpRecipeBook`: the `RecipeBook` of `tilttek/crafting` and its rules read from one configuration, the keys
  `skills`, `workshop`, `minutes` and `window` taken out of each recipe before `RecipeBook::fromArray()`, the refusals
  of `tilttek/crafting` wrapped, written back by `toArray()`; no rules for a recipe left without any.
- `Skills`, `CraftingContext` and `Eligibility`: the character's skills read by the application, on the field or
  between games at a workshop or none, and every reason to refuse in a sentence.
- `LarpCrafter`: a preview (`LarpPlan`), the recipes startable now, a start under a key — a recipe without time crafted
  at once by `Crafter::craft()`, a timed recipe taking its ingredients in a craft of the inventory under `<key>/start`
  and giving its items once collected under `<key>/finish` —, `collect()`, `interrupt()` (ingredients lost), at most
  20 crafts under way per character, a craft resumed after a cut without moving anything twice, conflicts of versions
  settled; a timed evolution named when its item is given.
- `Job` and `JobState`: one craft per key, immutable and versioned, with its stored form checked on reading (RFC 3339
  dates read back to the same text).
- `Contract\JobStoreInterface` and `Store\InMemoryJobStore`, saving over the version.
- `ItemCards`, `ItemCard`, `CardSigner` and `CardCheck`: one card per item given, a serial number drawn from the key
  and the item, a code of 60 bits of HMAC-SHA-256 under a key derived by HKDF from the game's secret, in Crockford's
  base 32 (I, L, O read 1, 1, 0), an expiry, four previous secrets accepted, compared in constant time.
- `Event\CraftStarted`, `Event\CraftFinished` and `Event\CraftInterrupted`, naming identifiers only.
- `Exception\LarpCraftingExceptionInterface`, `InvalidLarpCrafting`, `LarpCraftRefused` and `JobConflict`.
- The fuzz target `larp-recipe-book` and the benchmark of a book of 1 000 recipes, a timed craft, the startable
  recipes, a stored craft read back and a card signed and checked.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
