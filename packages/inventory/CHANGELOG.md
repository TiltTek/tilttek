# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/inventory` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.3.1-alpha.

### Security

- Requires `tilttek/rpg-systems` 0.1.4-alpha, its latest security release; earlier versions are no longer accepted.

## 0.3.0-alpha - 2026-12-18

### Added

- Hidden items: `Item::$hidden` and `Item::withHidden()`, `Inventories::add(..., hidden: true)`, `hide()` and
  `reveal()`, logged and told as `Change::Hidden` and `Change::Revealed`. A hidden item stays hidden when it moves,
  splits, is equipped or is transferred.
- The public views, for whoever may not see what is hidden: `publicItems()`, `publicItemsAt()`, `publicLoad()`,
  `publicLoads()` and `publicFill()`, which leave out the hidden items and all a hidden container holds.

### Security

- A public total never gives a hidden item away: the public load counts its total, its band and its room without the
  hidden items, a carrier of hidden items only has no public load, and the public fill of a hidden container is
  refused as if it did not exist. The full views, `load()`, `loads()` and `fill()`, still count them, as the carrying
  rules do.

## 0.2.0-alpha - 2026-12-08

### Added

- `CharacterSheet\SheetGear`, an optional integration with `tilttek/character-sheet`, now suggested and required in
  development: what a carrier has equipped in an inventory, with the bonuses the application gives each item key, as
  equipped items of its sheet under `inventory.` then the key, which give to the stats its formulas read as
  `gear.<stat>`; put on a sheet after its own items, in place of those an earlier call put there.
- `CharacterSheet\SheetCapacity`, a `Contract\CarrierCapacity` of the same integration: each carrier's capacity read
  from a value of its sheet, the derived value `carry` by default, through the sheet the application gives each carrier;
  the rules' default for a carrier without a sheet, whose sheet is not found or has no rules, or computes no such value.

## 0.1.0-alpha - 2026-11-27

### Added

- `Inventory`: an inventory under the application's reference, for an owner — a character or a party —, with a name of
  1 to 100 characters and the key of its game system or none.
- `Inventories`: opening, renaming, changing the system and closing an inventory; reading an owner's inventories, the
  items and the items at a place; erasing a reference from every inventory and log. The application decides who may act
  and passes the acting reference, which the log and the events carry.
- `Item` and `Burden`: items under keys, a quantity of 1 to 1,000,000, the weight of one unit in the system's whole unit
  and the slots of a stack, so that one item serves systems that count weight and systems that count slots; adding,
  increasing, decreasing and removing.
- `Place`: the stash, a carrier under the application's reference, or a container of the same inventory, written and
  read back as text.
- `Container` and `Fill`: containers with bounds by weight and by slots, nested to a bounded depth, never inside
  themselves, whose contents may weigh nothing; what a container holds against its bounds.
- Moving an item whole or part of a stack under a new key, a container with what it holds; equipping what a carrier
  holds directly; transferring an item or part of a stack to another inventory.
- `CarryRules`, `LoadBand`, `Measure` and `Load`: the carrying rules of a system — weight or slots, 1 to 10 load bands
  as exact fractions of the carrier's capacity, refusal over capacity or not — and the load of each carrier, in whole
  numbers.
- `LogEntry`: the log of every change — item, units, from where to where, who, why, when —, the newest kept within a
  bound and read the newest first.
- `Limits`: inventories per owner, items per inventory, container depth and log entries per inventory, by default 20,
  1000, 4 and 1000.
- `Contract\InventoryStore`, with `Store\InMemoryInventoryStore`.
- `Contract\RuleBook` and `Contract\CarrierCapacity`, with `Rules\StaticRuleBook` and `Rules\DefaultCapacity`.
- `Contract\InventoryObserver`, told `InventoryChanged` with its `Change`, identifiers only.
- Exceptions under one `InventoryException` interface: `InventoryRefused` with its `Refusal`, `UnknownInventory` and
  `InvalidInventory`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
