# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/game-engine-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.4.1-alpha.

### Fixed

- The documentation installs the recipes of the kit one at a time, from the address of the PHIL UX kit, and says that
  `symfony/http-client` is needed: its command named several at once and a kit the Toolkit does not know, which
  `ux:install` refuses.

## 0.4.0-alpha - 2026-12-29

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings the identifiers and the codes to `utf8mb4_bin` and keeps every row. See [Upgrading from
0.3](doc/storage.md#upgrading-from-03). On PostgreSQL, there is nothing to run.

### Changed

- The development requirements name `phil/bench`, which runs the benchmarks.

### Security

- On MySQL and MariaDB, the identifier `Table-1` no longer opens, appends to or removes the table `table-1`: the tables
  took the default collation of the server, which ignores case and accents. `GameEngineTables::configure()` takes the
  platform of the connection, which the schema listener gives.
- On MySQL and MariaDB, the identifier `table-1` followed by a space no longer opens or removes the table `table-1`:
  these databases ignore the spaces that end a text, and the lengths are compared too.

## 0.3.1-alpha - 2026-12-22

### Security

- Refuses `twig/twig` before 3.32.1 when installed: the security release of Twig of 2026-12-21 fixes the advisories on
  the earlier versions, which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`,
  `CVE-2026-156285` and `CVE-2026-156286`.

## 0.3.0-alpha - 2026-12-18

### Added

- `view.audience_log`: without a resolver, lets the audience read the whole log of every finished table too; off by
  default.
- `log_page`: the most moves a page of a log holds, 1 to 256 (the default), given to the library's `Tables`: the log
  endpoint, `GameTables` and the `verify` command never hold more of a log at once.

### Changed

- `GET /{table}/log` answers a page of the log: the header with its commitment, `total`, at most 256 moves from the
  move `from` of the query, 1 by default, and `next`, where the next page starts, null on the last; a `from` out of the
  log is answered 400. A reader puts the pages end to end before replaying them. `GameTables::finishedLogPage()` gives
  the same page.
- `Viewer::seat()` and `Viewer::audience()` take a last argument, `log`, whether the reader may read the whole log of a
  finished table: true by default for a seat, so the players at a table read the log of their game, false for the
  audience. A resolver gives `log: false` to a seat that may not, and `log: true` to an audience that may.
- `GameTables::log()` and `GameTables::finishedLog()` give the `LogPages` of `tilttek/game-engine`, no longer a
  `GameLog`: the moves are read page by page as they are gone through.
- `tilttek:game-engine:verify` reads the log a page at a time, never the whole log at once, and fails when it changed
  while it was read: a move made meanwhile.
- Requires `tilttek/game-engine` 0.2.0-alpha, for its `Tables::finishedLogPage()` and its `LogPages`.
- The development requirements take `phil/ux-kit-bundle`, the new name of `phil/ux-kit`, which the suggestions name too.
- Accepts `tilttek/game-engine` 0.2, the minor version its main branch opens, as well as 0.1.3.

### Security

- The audience allowed to read the view of a table no longer reads its whole log once the game is over: the log holds
  every move as it was made — the text of a role-playing scene's notes, where the view shows their number. The log
  endpoint answers 403 to a reader whose `Viewer` lacks the `log` permission, the audience by default (audit T-42).
- The log endpoint no longer holds the whole log of a finished table, nor its JSON, in memory: a long game could
  exhaust the memory of the server at each read. It reads at most 256 moves per request (audit T-46), `log_page`
  once it is set.
- Refuses `symfony/http-foundation` and `symfony/routing` before 8.2.2 when installed: the package runs them when the
  application has them, and the security releases of Symfony of 2026-12-16 fix the advisories on the earlier versions,
  which are no longer accepted. The advisories fixed: `symfony/http-foundation` `CVE-2026-149603` (high),
  `CVE-2026-149628` (high), `CVE-2026-151726` (high), `CVE-2026-149601`, `CVE-2026-149602`, `CVE-2026-149622`,
  `CVE-2026-151222` and `CVE-2026-150267`; `symfony/routing` `CVE-2026-149619`, `CVE-2026-149620` and `CVE-2026-149621`.

## 0.2.5-alpha - 2026-12-16

### Security

- Requires `tilttek/game-engine` 0.1.2-alpha, its latest security release; earlier versions are no longer accepted.

## 0.2.4-alpha - 2026-12-11

### Security

- Requires Symfony UX 3.9 (`symfony/ux-twig-component`), for its hardening of the requests the components answer;
  earlier versions are no longer accepted.

## 0.2.3-alpha - 2026-11-29

### Changed

- The bundle requires `tilttek/game-engine` `^0.1.1@dev`, whose `Contract\SeedDisclosure` the bundle gives to
  `Tables`.

### Security

- The service `Tilttek\GameEngine\Contract\SeedDisclosure`, when the application registers one, is given to the
  library's `Tables`, and `GET /{table}/log` answers 409 while it withholds the seed of a finished table: the log of a
  daily game of `tilttek/mini-games` no longer shows the seed every player of the day shares before the day is over.

## 0.2.2-alpha - 2026-11-25

### Security

- `twig/twig` older than 3.31.1 refused, for the security fixes of that version: its sandbox checks the policy in more
  places, and a template can no longer replace the content of a `Markup`.

## 0.2.1-alpha - 2026-11-24

### Changed

- `phil/ux-kit` is a development requirement: the functional test renders the template of a table with its recipes
  Card and Badge read from `vendor/`, and checks their markup on every run, without looking for the kit beside the
  repository.
- Requires the latest minor of each dependency: `doctrine/orm` 3.8, `doctrine/dbal` 4.6, `doctrine/doctrine-bundle` 3.4,
  `twig/twig` 3.31, `symfony/ux-twig-component` 3.8.

## 0.2.0-alpha - 2026-11-14

### Fixed

- `GameTables::log()` gave the log of a table, seed included, while its game went on, though the seed tells the draws
  to come. It is now refused with `GameInProgress` until the game is over, the same as `finishedLog()`.

### Changed

- `tilttek:game-engine:verify` reads the log through the library's `Tables`, a game still going on included: its
  constructor takes `Tables` instead of `GameTables`. It shows the commitment to the seed, never the seed.

## 0.1.0-alpha - 2026-11-13

### Added

- `TilttekGameEngineBundle` and its configuration `tilttek_game_engine`: the store, its connection, the state cache,
  the lock, Mercure, the viewer, the role-playing scene, the translation domain and the subdirectory of the kit.
- The games: every service implementing `Contract\Game` of `tilttek/game-engine`, tagged by autoconfiguration and
  gathered by name, and the library's role-playing scene on demand.
- `DbalLogStore` and `GameEngineTables`: the logs on Doctrine DBAL, on MySQL, PostgreSQL or SQLite, in two tables, the
  seats, options and payloads as JSON text in the order they were written; the header of a log read from one row, with
  its number of moves and a revision that never goes down; the moves read window by window; a move appended or taken
  back in one statement that compares the number of moves and the revision, a concurrent move refused, the primary key
  against two moves of one number, a whole log read back up to the number of moves of its table, and a table deleted
  with its moves.
- `GameEngineSchemaListener`: the tables of the logs in the schema the ORM generates for their connection.
- `CacheStateCache`: the states in a PSR-6 pool as the JSON text of `Snapshot::toArray()`, with the revision of their
  log and the commitment to their seed, a state JSON would not give back left uncached, what the pool gives back
  checked and forgotten when refused, a later revision of a table never written over — under the lock of its key when
  a lock factory is configured —, and an optional lifetime.
- `GameTables`, `Contract\TableLock` and `SymfonyTableLock`: the library's tables on the configured services, tagged
  `kernel.reset`, each move and move taken back made under the lock of its table on Symfony's lock factory, with its
  time to live, and no move taken back once the game is over.
- `SeatIdentifiers` and `IdentifyingSeat`: a table opened only with opaque seat identifiers, a seat that looks like an
  email address or a reference to a member refused.
- `MercureTablePublisher` and `TableTopic`: every change published privately on the topic of its table, with
  identifiers and counters only, a hub that fails logged rather than thrown.
- `TableController`, `Viewer`, `Contract\ViewerResolver` and `AudienceViewerResolver`: the endpoints of the view of a
  seat, with its preferences, and of the log of a table whose game is over, checked to be the log of its finished
  state, through the application's resolver, the audience opened only on demand, never cached.
- `tilttek:game-engine:setup`, which creates the tables of the logs or shows their SQL, and
  `tilttek:game-engine:verify`, which replays a log against the commitment to its seed.
- The template of a table built of the recipes Card and Badge of the PHIL UX kit, the Twig functions
  `tilttek_game_table()`, `tilttek_game_engine_kit()` and `tilttek_game_engine_domain()`, and its texts in English and
  French.
- The Stimulus controller `game-table`, which reads the view of the reader's seat again at each update the Mercure hub
  pushes and dispatches it as an event.
- The Flex recipe, in `recipe/0.1/`.
- Benchmarks of the storage of a table and of a table of 8 000 moves.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
