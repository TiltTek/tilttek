# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/dice-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.5.0-alpha.

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings the identifiers to `utf8mb4_bin` and keeps every row. It stops if a table holds two identifiers that differ by
final spaces only. See [From 0.4 to 0.5](doc/upgrading.md#from-04-to-05). On PostgreSQL, there is nothing to run.

### Security

- On MySQL and MariaDB, the macros and the rolls of `ann` are no longer read, replaced, exported or erased as those of
  `Ann` or `ánn`: `BinaryKeysListener` gives the owner, the context and the name of a macro the `utf8mb4_bin` collation,
  in place of the default one of the server, which ignores case and accents.
- On MySQL and MariaDB, the macros and the rolls of an owner or a context are no longer taken for those of an identifier
  that differs by final spaces only, which these databases ignore: the lengths are compared too.

### Changed

- The proof page of a hidden roll revealed says when it was a decoy, which `tilttek/secret-rolls` 0.4 rolls, and its
  recipe counts the `true` that ends the JSON of a decoy. The recipe is a translation key: an application that
  translates it takes the new sentence.

## 0.4.0-alpha - 2026-12-26

### Security

- A macro counts against the 32 an input expands before it is read: a chain of macros naming one another was read to its
  end, one query for each, before it was refused (audit T-5).
- Requires `tilttek/dice` 0.4.0-alpha, its latest security release; earlier versions are no longer accepted.

### Added

- `limits.reused`, 1,000 by default: the dice and items a roll takes again, the new limit of `tilttek/dice` 0.4.

### Changed

- A roll that takes more than 1,000 dice or items again is refused, and a roll of the journal that goes past it no
  longer replays unless `limits.reused` is raised; see [Upgrading](doc/upgrading.md#from-03-to-04).

### Fixed

- Each key of `limits` reaches the limit it names, whatever the order in which the application writes them: they were
  passed by position, so that `limits: { text: 500 }` alone set the limit of dice to 500.

## 0.3.1-alpha - 2026-12-22

### Security

- Refuses `twig/twig` before 3.32.1 when installed: the security release of Twig of 2026-12-21 fixes the advisories on
  the earlier versions, which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`,
  `CVE-2026-156285` and `CVE-2026-156286`.

## 0.3.0-alpha - 2026-12-18

### Added

- A proof page shared by the rolls of `tilttek/dice`, the hidden rolls of `tilttek/secret-rolls` and the draws of
  `tilttek/loot-tables`: `Application\Proof` reads what each library publishes — `Proof::ofRoll()`,
  `Proof::ofSecretRoll()`, `Proof::ofLootDraw()` — and `dice_proof(proof)` shows the verdict, what was published before
  the roll, what the reveal published, the outcome, and how to check it alone. The bundle requires neither library: the
  verdict is the one their verifiers give. A proof that does not read throws `InvalidProof`.

### Security

- Refuses `symfony/form` and `symfony/validator` before 8.2.2 when installed: the package runs them when the application
  has them, and the security releases of Symfony of 2026-12-16 fix the advisories on the earlier versions, which are no
  longer accepted. The advisories fixed: `symfony/form` `CVE-2026-151734` and `CVE-2026-149616`; `symfony/validator`
  `CVE-2026-151738` (high).

## 0.2.5-alpha - 2026-12-08

### Fixed

- The journal keeps the moment of a roll in UTC and reads it back in UTC: under a PHP time zone other than UTC, a roll
  given a date in UTC came back shifted by the zone's offset. An application whose PHP time zone is not UTC converts
  the rows already kept once; see [Upgrading](doc/upgrading.md).

## 0.2.4-alpha - 2026-11-25

### Security

- `twig/twig` older than 3.31.1 refused, for the security fixes of that version: its sandbox checks the policy in more
  places, and a template can no longer replace the content of a `Markup`.

## 0.2.3-alpha - 2026-11-24

### Changed

- Requires the latest minor of each dependency: `doctrine/orm` 3.8, `doctrine/dbal` 4.6, `doctrine/doctrine-bundle` 3.4,
  `twig/twig` 3.31, `symfony/translation-contracts` 3.8.
- `tilttek/dice` 0.3 required: 0.2 is no longer accepted.

## 0.2.2-alpha - 2026-11-20

### Changed

- `tilttek/dice` 0.2 or 0.3 required: 0.1 is no longer accepted.

### Fixed

- The package folder of the monorepo no longer holds a `dice` symbolic link to `tilttek/dice`; nothing read it, and
  the published package never contained it.

## 0.2.1-alpha - 2026-11-17

### Changed

- `DiceRolls::verify()` follows the commitments of `tilttek/dice` 0.3, which bind the nonce of one roll: publish
  `$seed->commitment($nonce)` before the player sends the client seed, as the documentation of verifiable rolls shows.
- `tilttek/dice` 0.3 accepted as well as 0.1 and 0.2.

## 0.2.0-alpha - 2026-11-14

### Added

- `DieAppearance` takes `ink`, the colour of the numbers written `#rrggbb`, and `texture`, a key the application
  resolves to its own picture — 1 to 128 characters among `a-z`, `0-9`, `.`, `_`, `/` and `-`, starting with a letter
  or a digit, without `..`, `//` or a final `/` —, after `image`, by name. `readableInk()` gives the ink, or, on a
  coloured die without one, black or white, whichever contrasts more with the colour, at least 4.5:1; `toArray()` gives
  the appearance with that ink.
- `Contrast`: the contrast of two colours as WCAG 2 measures it, the relative luminance of a colour, and the ink that
  reads on a face.
- The context of a roll — a table, a game —: an optional `ResourceReference` given to `rollReplayable()` by name, kept
  in the nullable column `context` of `tilttek_dice_roll`, indexed with `rolled_at`, and read by
  `RecordedRoll::context()`.
- `rollReplayable()` takes a `key`, by name, after the context: the roll's identifier is drawn from the owner and the
  key, and the same call again returns the roll kept instead of rolling again.
- `RollRecorded`, dispatched by `DiceRolls` after each replayable roll it saves when the application has an event
  dispatcher, with the identifiers of the roll, its owner and its context; `RollRecorded::key()`, the roll's
  identifier. It is dispatched at least once: a roll whose listener failed keeps its event due, and the same keyed call
  or `DiceRolls::deliver()` dispatches it again, `deliver()` returning false when it was dispatched already. Its
  listeners must be idempotent.
- `RecordedRoll::isDelivered()` and `markDelivered()`, kept in the new `delivered` column of `tilttek_dice_roll`, true
  for the rows already kept.
- `DiceRolls::rollsIn()`, a context's latest rolls, and `DiceRolls::recorded()`, rolls by their identifiers in the order
  asked, at most 500 distinct ones at once.
- `Accessibility`, standard or high contrast: the viewer's accessibility, passed to the appearance by
  `DiceRolls::appearance()`, `DiceExtension::view()` and `dice_roll_detail()` as a fourth argument, `'high-contrast'`
  or `'standard'`; any other text is no preference.
- `doc/upgrading.md`: the migration of the `context` and `delivered` columns and the changes from 0.1 to 0.2.

### Changed

- `DiceAppearance::appearance()` takes the viewer's accessibility, `?Accessibility $viewer = null`; an application's
  own implementation of the port declares it, even to ignore it.
- `RecordedRollRepository` has `getMany()`, at most `RecordedRollRepository::MANY` identifiers, and `ofContext()`; an
  application's own implementation of the port adds them.
- The detail of a roll writes `--tilttek-dice-ink` next to `--tilttek-dice-color` and `data-dice-texture` on a
  member's set, and `DiceExtension::view()` gives the appearance's `ink` and `texture`.
- `psr/event-dispatcher` is required.
- `tilttek/dice` 0.2 accepted as well as 0.1.

## 0.1.0-alpha - 2026-11-11

### Added

- `RecordedRoll`, the row of the table `tilttek_dice_roll` — identifier, canonical expression, seed, rounding, result,
  owner and date — and its port `RecordedRollRepository`, on Doctrine or in memory. The journal in memory empties itself
  when the kernel resets.
- `DiceRolls`: parse, write and translate in the reader's notation, read a command of Rolisteam's DiceParser, plain
  rolls from a secure source, replayable rolls kept and replayed with their rounding, verifiable rolls and their
  verification, each with the rounding the caller gives, a member's rolls and their erasure; `Replay` and
  `UnknownRoll`.
- `DiceMacro`, the row of the table `tilttek_dice_macro` — level, owner, name and expression —, `MacroLevel` and the
  port `DiceMacroRepository`, on Doctrine or in memory. The macros in memory empty themselves when the kernel resets.
- `DiceMacros` and `MacroShelves`: macros of a site, a table and a member, named `$name` and resolved by token into
  their tree, looked for on the member's shelf, then the table's, then the site's, the names of a macro from its own
  level on; a macro defined only when it parses, one that names itself refused, 32 expansions per input at most,
  removal, listing and erasure by owner; `InvalidMacro`.
- `DiceAppearance`, the extension point that dresses a member's dice, with `DieAppearance` and `NoDiceAppearance`.
- `TilttekDiceBundle`, alias `tilttek_dice`: limits — dice, sides, explosions, instructions, length, rerolls,
  repetitions and the characters of a text —, custom dice, notations, appearance service, translation domain, store and
  entity manager; the tables of the journal and the macros mapped for Doctrine.
- `DiceServices`: the library's `Limits`, `CustomDice`, `Notations`, `Dialects` and `DiceRoller`, a secure randomizer,
  the journal, the macros, the appearance, `DiceRolls` and `DiceMacros`; custom dice and notations built once when the
  container is compiled; dialects added by the `tilttek_dice.dialect` tag.
- `DiceExtension`: the Twig filters `dice_notation` and `dice_dialect`, the functions `dice_roll`, `dice_roll_detail`
  and `dice_text`, and the template of an accessible detail of a roll, with every set of dice of the roll and the
  texts and lists it gave, translated and escaped by the template itself, even where the application turns
  autoescaping off.
- The `DiceExpression` constraint and its validator, and the `DiceExpressionType` field.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
