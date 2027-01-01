# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/dice-tower-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.5.0-alpha.

**When upgrading**: a template or a code that reads the dice of an entry finds the totals of a group apart. See
[From 0.4 to 0.5](doc/upgrading.md#from-04-to-05).

### Security

- `TableDepartures` names the events of the application that end an access, and the bundle renews the topic of the
  tables they concern: a viewer removed from a table no longer keeps its live rolls because a call to `renew()` was
  forgotten.

### Added

- `TowerEntry` gives `droppedAt`, and its payload `dropped_at`: when the roll fell in the tower, which may be long after
  it was rolled.
- The values `stopped`, `group` and `partial` of the controller, and their words in the catalogues.
- `dice_tower()` takes `texts`, the words of the lists to translate in a live roll.

### Changed

- `TowerView` no longer gives the totals of a group among the `dice`: `groups` holds each expression with its total and
  its dice, and `loose` the dice rolled outside the groups.
- The development requirements name `symfony/event-dispatcher-contracts`, which a test uses.

### Fixed

- Without any custom die, the live rolls appear again: the page gave the controller an empty list where it reads an
  object, and no new roll was shown.
- A custom die whose faces are identified by numbers shows the face it fell on: the tower showed the label of another
  face, or its value alone.
- The dice of a group are shown with their total, and those of a group left out are said not to count: totals and faces
  were listed together.
- A roll of many additions keeps its dice, and one of more than 500 dice says that some are not listed: the total was
  right, the detail cut without a word.
- The tower says when its live rolls have stopped for good, access refused or no route of the missed entries, instead of
  promising the missed rolls.
- A hub that refuses the connection, its cookie expired, is subscribed to again with a new one: the live rolls stopped
  without a word.
- A roll that gives a text says it in the language of the page as it falls: the translation key, `gem.ruby`, was shown
  until the page was loaded again.

## 0.4.0-alpha - 2026-12-29

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings the identifiers to `utf8mb4_bin` and keeps every row. It stops if a table holds two identifiers that differ by
final spaces only. See [From 0.3 to 0.4](doc/upgrading.md#from-03-to-04). On PostgreSQL, there is nothing to run.

### Security

- On MySQL and MariaDB, the rolls dropped at the table `ann` are no longer shown at `Ann` or `ánn`, nor erased with
  those of a roller whose identifier differs by case or accents: `BinaryKeysListener` gives the table and the roller the
  `utf8mb4_bin` collation, in place of the default one of the server, which ignores case and accents.
- On MySQL and MariaDB, the rolls of a table or a roller are no longer taken for those of an identifier that differs by
  final spaces only, which these databases ignore: the lengths are compared too.
- Requires `tilttek/dice-bundle` 0.5.0-alpha, its latest security release; earlier versions are no longer accepted.

## 0.3.0-alpha - 2026-12-26

### Added

- `DiceTower::after()` gives a `TowerPage`: the entries after a position, and whether others follow them. The answer of
  the route of the missed entries says it too, as `more`.

### Changed

- The development requirements take `phil/ux-kit-bundle` 0.11, the minor version released with it, and no earlier one.

### Security

- Requires `tilttek/dice` 0.4.0-alpha and `tilttek/dice-bundle` 0.4.0-alpha, their latest security releases; earlier
  versions are no longer accepted.

### Fixed

- A read of the missed entries that fails is tried again, and the live entries wait for it: the first one to arrive was
  shown, and those missed before it were never asked for again.
- An absence longer than the `history` is read page after page: only the first page was, and a live entry arriving
  meanwhile hid the rest for good.
- A topic renewed while the missed entries are read is subscribed to: the viewer stayed offline until the page was
  loaded again.
- A renewal whose notice was lost is found when the connection comes back, by the address the route gives: the page
  went back to the former topic and received nothing more, without a word.
- A tower taken off the page opens no connection when an answer comes late, and one put back on it no longer fails on
  the read of its first stay.
- The status line says the connection lost until the missed entries are read: it was emptied before, even when the read
  then failed.
- The rolls erased from the journal take no place among the entries read, those after a position or the last ones: a
  page full of them came back empty, although other entries followed.
- `TowerDrop` keeps `droppedAt()` in UTC and gives it in UTC: under a PHP time zone other than UTC, it came back
  shifted, or an hour off the night the clocks go back. The column does not change; an application whose clock does not
  give UTC converts the drops already kept once; see [Upgrading](doc/upgrading.md#from-021).

## 0.2.1-alpha - 2026-12-22

### Changed

- The development requirements take `phil/ux-kit-bundle` 0.10, the minor version released with it, and no earlier one.

### Security

- Refuses `twig/twig` before 3.32.1 when installed: the security release of Twig of 2026-12-21 fixes the advisories on
  the earlier versions, which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`,
  `CVE-2026-156285` and `CVE-2026-156286`.
- Requires `tilttek/dice-bundle` 0.3.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.2.0-alpha - 2026-12-18

### Changed

- The package is now called `tilttek/dice-tower-bundle`, as its class `TilttekDiceTowerBundle` and its type
  `symfony-bundle` say: its namespace is `Tilttek\DiceTowerBundle\`, its assets `@tilttek/dice-tower-bundle` and its
  Stimulus controller `tilttek--dice-tower-bundle--tower`, whose rolls are dispatched as
  `tilttek--dice-tower-bundle--tower:drop`. `tilttek/dice-tower` is no longer released; there is no alias.
- The development requirements take `phil/ux-kit-bundle`, the new name of `phil/ux-kit`, which the suggestions name too.
- `TowerDropRepository` has `generation()` and `renew()`, `TowerPublisher` has `renewed()`, `TowerTopics` takes the
  log of the towers and gives a topic at a generation, and `TowerDrop::drop()` takes the position, after the table. The
  answer of the route of the missed entries carries `hub`, the address to subscribe to.
- The development requirements take `phil/ux-kit` 0.9, the minor version published on 2026-12-11, and no earlier one.

### Security

- Refuses `symfony/routing` before 8.2.2 when installed: the package runs it when the application has it, and the
  security releases of Symfony of 2026-12-16 fix the advisories on the earlier versions, which are no longer accepted.
  The advisories fixed: `symfony/routing` `CVE-2026-149619`, `CVE-2026-149620` and `CVE-2026-149621`.
- The positions of a tower are counted per table, from 1, by a cursor each table keeps in the new table
  `tilttek_dice_tower_cursor` and the store advances in a transaction: until now they were drawn from one sequence for
  every tower, so that the gaps between a table's entries told its viewers how much the other tables rolled.
  `TowerDrop` is keyed by its table and its position, and an erased drop's position is never given again. The drops
  already kept are renumbered by the migration of `doc/upgrading.md` (T-95).
- `DiceTower::renew($table)` moves a table to the next generation of its topic, for an application to call when a
  viewer loses access: until now the subscription and the authorization cookie given to a former viewer kept receiving
  every roll of the table. The former topic is told once, `{"renewed": true}`; the route of the missed entries gives
  an allowed viewer the address of the new topic and its authorization, and the overlay's controller subscribes again
  from it (T-33).
- Requires `symfony/http-foundation` and `symfony/http-kernel` 8.2.2: the security releases of Symfony of 2026-12-16 fix
  the advisories on the earlier versions, which are no longer accepted. The advisories fixed: `symfony/http-foundation`
  `CVE-2026-149603` (high), `CVE-2026-149628` (high), `CVE-2026-151726` (high), `CVE-2026-149601`, `CVE-2026-149602`,
  `CVE-2026-149622`, `CVE-2026-151222` and `CVE-2026-150267`; `symfony/http-kernel` `CVE-2026-149617` (high),
  `CVE-2026-149618`, `CVE-2026-149623`, `CVE-2026-149630`, `CVE-2026-149636`, `CVE-2026-149646`, `CVE-2026-150097` and
  `CVE-2026-151743`.

## 0.1.4-alpha - 2026-12-11

### Security

- Requires Symfony UX 3.9 (`symfony/stimulus-bundle`, `symfony/ux-twig-component`), for its hardening of the requests
  the components answer; earlier versions are no longer accepted.

## 0.1.3-alpha - 2026-12-01

### Security

- Requires `tilttek/dice-bundle` 0.2.4-alpha, which refuses a `twig/twig` older than 3.31.1, whose sandbox checks the
  policy in more places; earlier versions are no longer accepted.

## 0.1.2-alpha - 2026-11-25

### Changed

- The development requirements accept `phil/ux-kit` 0.6, the version published on 2026-11-24, and no earlier one, so
  that the package installs on its own beside the published version of the kit.

### Security

- `twig/twig` older than 3.31.1 refused, for the security fixes of that version: its sandbox checks the policy in more
  places, and a template can no longer replace the content of a `Markup`.

## 0.1.1-alpha - 2026-11-24

### Changed

- Requires the latest minor of each dependency: `doctrine/orm` 3.8, `doctrine/dbal` 4.6, `twig/twig` 3.31,
  `symfony/ux-twig-component` 3.8, `symfony/stimulus-bundle` 3.8.
- `tilttek/dice` 0.3 required: 0.2 is no longer accepted.

## 0.1.0-alpha - 2026-11-20

### Added

- `TilttekDiceTowerBundle` and its configuration: the history a viewer reads at once, the prefix of the topics, the
  service that says who may watch a table, the Mercure hub and its name, the message bus of the relays, the store and
  entity manager of the log, the subdirectory of the UX kit's recipes; `TilttekDiceBundle` required, whose journal
  holds the rolls.
- The log of the towers: `TowerDrop`, mapped for Doctrine in `tilttek_dice_tower_drop`, its position given by the
  database; `TowerDropRepository`, in Doctrine or in memory, emptied between two requests of a long-running process.
- `DiceTower`: an expression rolled in the journal and dropped in a table's tower, or a roll of the journal dropped by
  its identifier; the last entries of a table, or those after a position, as many as the history, a roll erased from
  the journal left out; the drops of a roller erased.
- `TowerEntry` and `RollSummary`: an entry as everyone at the table sees it, with identifiers and the bounded summary of
  its result only — each instruction's expression, total and output, and each set of dice with its custom die and
  every die's value, face and whether it counted.
- The private topic of each table, `TowerTopics`; `MercureTowerPublisher`, which pushes each entry to it and logs a
  hub that cannot be reached; `TowerSubscriptions`, which gives an allowed viewer the topic of the table only, in the
  authorization cookie, and the URL to subscribe to.
- `TowerEntriesController` and its route, `GET /dice-tower/{table}/entries?after=`, for allowed viewers only, never
  cached.
- The ports `TableAccess`, `TowerPublisher` and `TowerRelay`; `NoTableAccess`, which lets nobody watch, and
  `NoTowerPublisher`; `TowerRelays`, which hands each entry to every relay, at once or through a message bus as a
  `RelayDrop` of the table and the position, read again from the log by `RelayDropHandler`.
- Twig: `dice_tower()`, `dice_tower_topic()` and `dice_tower_kit()`; the overlay, a card of the UX kit with the last
  entries as a log, each face by its label and each die that did not count said in words; translations in English and
  French.
- The Stimulus controller of the overlay: each new entry added once and in order, the missed entries read from the log
  when the subscription opens, the live entries held back meanwhile, and each entry dispatched as
  `tilttek--dice-tower--tower:drop`.
- The Flex recipe in `recipe/0.1`: the bundle, `config/packages/tilttek_dice_tower.yaml` and the route of the missed
  entries.
- Documentation: installation, configuration, the tower in PHP, the overlay, extension points, testing and reference.
- Community files: contribution guide, code of conduct, security policy and MIT licence.
