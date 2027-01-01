# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/points-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.4.1-alpha.

### Security

- Refuses `tilttek/activity-bundle` before 0.3.1-alpha when it is installed, whose export of a member could miss their
  latest entries; earlier versions are no longer accepted.

### Changed

- The development requirements accept `tilttek/activity` 0.2, the minor version its main branch opens, as well as
  0.1.

## 0.4.0-alpha - 2026-12-29

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings the identifiers and the codes to `utf8mb4_bin` and keeps every row. It stops if a table holds two identifiers
that differ by final spaces only. See [Upgrading from 0.3](doc/database.md#upgrading-from-03). On PostgreSQL, there is
nothing to run.

### Security

- Refuses `tilttek/activity-bundle` before 0.3.0-alpha when it is installed, where MySQL and MariaDB took two members
  whose identifiers differ by case or accents for one; earlier versions are no longer accepted.
- On MySQL and MariaDB, the points of `ann` are no longer added to the balance of `Ann` or `ánn`, who could spend them,
  nor exported or erased with theirs, and two movement keys that differ by case or accents are two: the tables took the
  default collation of the server, which ignores case and accents. `PointsTables::configure()` takes the platform of the
  connection, which the schema listener gives.
- On MySQL and MariaDB, the balance, the holds, the lots and the movements of `ann` are no longer read, counted,
  exported or erased as those of a member whose identifier differs by final spaces only, which these databases ignore:
  the lengths are compared too. Neither spends the points of the other.

## 0.3.2-alpha - 2026-12-26

### Fixed

- Erasing a member paid from a hold keeps the payout in `tilttek_points_movement`, with `erased:member` in place of the
  member and no cause. It was deleted, so that the points paid came back to the hold and `release()` could give them to
  the payer. The payouts already deleted are not written again: [Privacy](doc/privacy.md#holds-damaged-before-032) has
  the query that lists the holds to check.
- The erasure report names the `cause` column of `tilttek_points_movement` as redacted, beside `debit` and `credit`.

## 0.3.1-alpha - 2026-12-16

### Changed

- Requires `tilttek/points` 0.4, the minor version published on 2026-12-15, and no earlier one.

### Security

- Requires `tilttek/points` 0.4.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.3.0-alpha - 2026-12-11

### Added

- `DbalLedger::held()`, the points an account holds, read from the balances of the holds its `Held` movements funded.
  The checkpoints of `tilttek_points_lots` keep what each open hold took from the lots; a checkpoint kept before has
  none.

### Changed

- Requires `tilttek/points` 0.3.0-alpha, released beside this version, for its holds; earlier versions are no longer
  accepted.
- The alias of the `main` branch is `0.3.x-dev`, the minor version these changes open, so that the packages that require
  0.3 install beside the main branch.

## 0.2.1-alpha - 2026-11-24

### Changed

- Requires the latest minor of each dependency: `doctrine/orm` 3.8, `doctrine/dbal` 4.6, `doctrine/doctrine-bundle` 3.4.

## 0.2.0-alpha - 2026-11-14

### Changed

- `PointsTables` adds a third table, `tilttek_points_lots`, which keeps the checkpoint of each account's lots in a
  currency, as JSON at a position; the application's next migration creates it.
- `DbalLedger` implements `Ledger::appendAfter()` under the lock row of the debited account, which payments take too,
  and `keptLots()` and `keepLots()` on `tilttek_points_lots`; forgetting the derived movements and erasing a member
  delete the checkpoints.
- The bundle requires `tilttek/points` `^0.2@dev`, whose `Ledger::appendAfter()`, `keptLots()` and `keepLots()`
  `DbalLedger` implements.

### Fixed

- An expiry no longer leaves a balance below zero when a spending of the same account slips between its read of the
  lots and its write, and no longer reads the whole history of the account at each spending.
- `PointsPrivacy` implements `Phil\PrivacyBundle\Application\Contract\PersonalDataExporter` and `PersonalDataEraser`,
  the interfaces `phil/privacy-bundle` exposes, and the bundle registers it when they exist: the export and the
  erasure of a member now reach it.

## 0.1.0-alpha - 2026-11-11

### Added

- `PointsTables` — `tilttek_points_movement`, one row per movement with its unique key, and `tilttek_points_lock`, one
  lock row per paying account and currency that counts its payments — and `PointsSchemaListener`, which adds them to
  the schema the ORM generates for the ledger's connection.
- `DbalLedger`: a movement written once by key, the insertion that writes nothing on a duplicate per platform
  (`ON CONFLICT DO NOTHING`, `INSERT IGNORE`, `INSERT OR IGNORE`), a payment that updates its account's lock row to hold
  its lock before it reads anything, at READ COMMITTED on MySQL and MariaDB and with locking reads inside a transaction
  the application opened, so that it checks the balance the last payment left, balances, nets and statements in SQL, the
  derived movements forgotten before a rebuild, the erasure of a member in one transaction, dates in UTC, and unreadable
  rows refused.
- `TilttekPointsBundle` and its configuration `tilttek_points`: the store (`doctrine` or `memory`), the DBAL connection,
  the currencies with their lifetimes, the default currency, the timezone of the caps, the earning rules, the
  projection's name, the batch size and the kind of a member for the privacy module; the currencies and the rules are
  checked when the container is compiled. The ledger in memory is tagged `kernel.reset`.
- `PointsServices`: the ledger, `Currencies`, `Rules`, `Points`, and `PointsProjection` tagged
  `tilttek_activity.projection` for `tilttek/activity-bundle`.
- Commands `tilttek:points:expire` and `tilttek:points:history` (`--currency`, `--after`, `--limit`).
- `PointsPrivacy`: the export and the erasure of a member's points for `phil/privacy-bundle` (module
  `tilttek_points`).
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
