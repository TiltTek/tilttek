# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/collections-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.4.1-alpha.

### Security

- Refuses `tilttek/activity-bundle` before 0.3.1-alpha when it is installed, whose export of a member could miss their
  latest entries; earlier versions are no longer accepted.

### Changed

- Accepts `tilttek/collections` 0.5, the minor version its main branch opens, as well as 0.4.1.
- The development requirements accept `tilttek/activity` 0.2, the minor version its main branch opens, as well as
  0.1.

## 0.4.0-alpha - 2026-12-29

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings the identifiers to `utf8mb4_bin` and keeps every row. It stops if a table holds two identifiers that differ by
final spaces only. See [Upgrading from 0.3](doc/database.md#upgrading-from-03). On PostgreSQL, there is nothing to run.

### Security

- Refuses `tilttek/dice-bundle` before 0.5.0-alpha when it is installed, where MySQL and MariaDB took two members whose
  identifiers differ by case or accents for one; earlier versions are no longer accepted.
- Refuses `tilttek/activity-bundle` before 0.3.0-alpha when it is installed, where MySQL and MariaDB took two members
  whose identifiers differ by case or accents for one; earlier versions are no longer accepted.
- On MySQL and MariaDB, the copies, the sets, the openings and the dice of `ann` are no longer read, replaced, exported
  or erased as those of `Ann` or `ánn`: the tables took the default collation of the server, which ignores case and
  accents. `CollectionsTables::configure()` takes the platform of the connection, which the schema listener gives.
- On MySQL and MariaDB, the copies and the dice of a member are no longer taken for those of an identifier that differs
  by final spaces only, which these databases ignore: the lengths are compared too. A row whose key is already the
  other's is refused with `IdentifierTaken`, and theirs stays as it is. A projection logs this as an error, skips the
  set completed and goes on for the others; correct one of the two identifiers, then rebuild it. Any other error still
  stops it.
- Refuses `tilttek/exchange-bundle` before 0.4.0-alpha when it is installed, where MySQL and MariaDB took two members
  whose identifiers differ by case or accents for one; earlier versions are no longer accepted.

## 0.3.1-alpha - 2026-12-26

### Changed

- The salts left out are derived from `kernel.secret` by HKDF, one key per draw: the days of the calendar that were not
  generated ahead draw other items, the loot draws otherwise and its `commitment()` changes. To keep the calendar you
  announced, run `tilttek:collections:daily` before updating. `verify()` takes the former salt as its second argument for
  the drops made before: give it on the server only, never to the members. An empty `APP_SECRET` is refused once a
  derived salt is needed. `CollectionsServices::DERIVED_SALT` and `DERIVED_LOOT_SALT` are removed.
- Requires `tilttek/collections` 0.4.1: with an earlier version, a day whose item changes stops the projection.

### Fixed

- `daily.salt` and `loot.salt` accept an environment variable, `%env(COLLECTIONS_LOOT_SALT)%`, as the documentation
  advised: the container refused to compile. An empty variable, or one shorter than 32 bytes, is refused at the first
  draw, with a message that names the option.

### Security

- **If you revealed the loot's salt without having given a `salt` in the configuration, change `APP_SECRET` now.** That
  salt was a label followed by `kernel.secret` in clear, and the documentation asked to publish it at the end of a
  season: whoever read it can forge what Symfony signs with that secret, such as signed URLs and remember-me cookies.
  Never reveal such a salt afterwards. If you published only its commitment, change `APP_SECRET` when it is short or easy
  to guess: it can be searched for offline.
- Refuses `tilttek/dice-bundle` before 0.4 when installed: 0.4.0-alpha is its latest security release, and earlier
  versions are no longer accepted.

## 0.3.0-alpha - 2026-12-22

### Changed

- The `foil` columns of `tilttek_collections_copy` and `tilttek_collections_completion`, false by default, `foil` in
  the primary key of the completions, and the table `tilttek_collections_loot`: generate the migration with
  `doctrine:migrations:diff`. `DbalCopyStore::consume()`, for the sets redone at levels of `tilttek/collections`.

- The development requirements accept `tilttek/exchange` 0.3, the minor version of its main branch, as well as 0.2.
- The development requirements take `tilttek/exchange` 0.4, the minor version published on 2026-12-15, and no earlier
  one.
- The development requirements take `tilttek/dice-bundle` 0.3, the minor version published on 2026-12-18, and no earlier
  one.
- The album has a budget of queries in the tests: two, whatever the number of copies. The development requirements
  take `phil/dev-tools` 0.9, which counts them.

### Added

- The loot of the activity: `loot` in the configuration — `enabled`, `rules` with `verb`, `chance` in ten-thousandths,
  `sets` and `weights`, `daily_cap`, `salt`, `projection` —, `ActivityLoot` and `LootProjection` tagged for
  `tilttek/activity-bundle`, `DbalLootStore` and `InMemoryLootStore`; the privacy module exports and erases the
  drops.
- `levels`, `foil_rewards` and `version` of a set and `foil_chance` of a pack in the configured catalog.

### Security

- The keys leave `tilttek_collections_copy` for the new table `tilttek_collections_claim`, exported to and erased with
  the member each gave a copy to, never shown to the one who holds the copy after a trade. The migration
  `doctrine:migrations:diff` generates needs one statement added to carry the keys over: see the database page.
  Requires `tilttek/collections` 0.4.
- Refuses `twig/twig` before 3.32.1 when installed: the security release of Twig of 2026-12-21 fixes the advisories on
  the earlier versions, which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`,
  `CVE-2026-156285` and `CVE-2026-156286`.

## 0.2.3-alpha - 2026-11-29

### Security

- `CollectionsInventory` carries the tag `tilttek_exchange.connection` with the connection of the copies, null with
  `store: memory`, so that `tilttek/exchange-bundle` refuses to compile a container where trades would move the copies
  and the points on two connections.

## 0.2.2-alpha - 2026-11-25

### Security

- `twig/twig` older than 3.31.1 refused, for the security fixes of that version: its sandbox checks the policy in more
  places, and a template can no longer replace the content of a `Markup`.

## 0.2.1-alpha - 2026-11-24

### Changed

- Requires the latest minor of each dependency: `doctrine/orm` 3.8, `doctrine/dbal` 4.6, `doctrine/doctrine-bundle` 3.4,
  `twig/twig` 3.31.

## 0.2.0-alpha - 2026-11-14

### Changed

- `DbalOpeningStore::complete()`: the copies of an opening inserted without them, written by an update once given,
  for `tilttek/collections` whose `Packs::open()` reserves the key before it gives any copy.
- The bundle requires `tilttek/collections` `^0.2@dev`, whose `Pack\OpeningStore::complete()` `DbalOpeningStore`
  implements.
- `tilttek/dice-bundle` 0.2 accepted as well as 0.1.
- `CollectionDiceAppearance::appearance()` takes the viewer's accessibility of `tilttek/dice-bundle` 0.2, and gives
  a set's die the same look whatever it is.

### Fixed

- `CollectionsPrivacy` implements `Phil\PrivacyBundle\Application\Contract\PersonalDataExporter` and
  `PersonalDataEraser`, the interfaces `phil/privacy-bundle` exposes, and the bundle registers it when they exist: the
  export and the erasure of a member now reach it.

## 0.1.0-alpha - 2026-11-11

### Added

- `AlmanacDateRule`: an item of the day on the dates a rule of `phil/almanac` computes, for 1 to 366 days.
- `CollectionsTables`, `CollectionsSchemaListener` and `Rows`: the six tables — copies, completions, openings, choices,
  daily, definitions — added to the schema the ORM generates for their connection, the insertion that writes nothing
  on a duplicate per platform, and the reading of texts, integers, booleans, dates, lists and references.
- `DbalCopyStore`, `DbalCompletionStore`, `DbalOpeningStore`, `DbalChoiceStore` and `DbalDailyStore`: the library's
  stores on DBAL, a copy reassigned by an update that names its owner.
- `DbalCatalog`: the catalog in `tilttek_collections_definition`, each definition as JSON in the order it was first
  defined, the whole catalog checked before a definition is written or removed.
- `TilttekCollectionsBundle`: the `tilttek_collections` configuration — store, connection, timezone, locale, catalog in
  configuration or in the database (not both), rarities, items, sets and packs by code with their keys kept as written,
  the item of the day (enabled, verbs, a secret salt of 32 bytes or more or one derived from `kernel.secret`, sets,
  fixed and computed dates, projection), translation domain and member kind —, and the privacy module when
  `phil/privacy-bundle` is installed.
- `CollectionsServices`: the five stores on DBAL or in memory, the catalog checked when the container is compiled or
  read from the database, the timezone and every date checked too, `Collections`, `Packs` with secure seeds,
  `DiceShelf`, `DailyCalendar`, `Daily`, `MemberData`, the projection tagged for `tilttek/activity-bundle` when the item
  of the day is enabled, and the inventory, dice appearance, commands and Twig functions when their packages are
  installed. The stores in memory are tagged `kernel.reset`.
- `CollectionsInventory`: the copies as the inventory of `tilttek/exchange`, a refusal of the collections turned into
  its `NotOwned`.
- `CollectionDiceAppearance`: the die a member chose as the appearance `tilttek/dice-bundle` shows, named in the
  configured locale.
- `DispatchingObserver` and `CopyGranted`: a copy given and the library's `SetCompleted` dispatched as events.
- `CollectionsExtension` and the templates `album.html.twig`, `daily.html.twig` and `odds.html.twig`, with their
  English and French translations.
- `DailyCommand`, `GrantCommand` and `AlbumCommand`: `tilttek:collections:daily`, `tilttek:collections:grant` and
  `tilttek:collections:album`.
- `CollectionsPrivacy`: the module `tilttek_collections` of `phil/privacy-bundle`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
