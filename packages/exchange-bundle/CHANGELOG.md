# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/exchange-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.4.0-alpha.

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings the identifiers and the codes to `utf8mb4_bin` and keeps every row. It stops if a table holds two identifiers
that differ by final spaces only. See [Upgrading from 0.3](doc/database.md#upgrading-from-03). On PostgreSQL, there is
nothing to run.

### Changed

- The development requirements accept `phil/privacy-bundle` 0.7, the minor version its main branch opens, as well as
  0.6.

### Security

- On MySQL and MariaDB, the reservations, transfers and offers of `ann` are no longer read, counted, exported or erased
  as those of `Ann` or `ánn`, and two keys or items that differ by case or accents are two: the tables took the default
  collation of the server, which ignores case and accents. `ExchangeTables::configure()` takes the platform of the
  connection, which the schema listener gives.
- On MySQL and MariaDB, the reservations, transfers and offers of `ann` are no longer read, counted, exported or erased
  as those of a member whose identifier differs by final spaces only, which these databases ignore: the lengths are
  compared too. The offer that would hold the second of two such items is refused with `ExchangeRefused`.
- Refuses `tilttek/points-bundle` before 0.4.0-alpha when it is installed, where MySQL and MariaDB added together the
  points of two members whose identifiers differ by case or accents; earlier versions are no longer accepted.

## 0.3.2-alpha - 2026-12-18

### Security

- Refuses `symfony/form` before 8.2.2 when installed: the package runs it when the application has it, and the security
  releases of Symfony of 2026-12-16 fix the advisories on the earlier versions, which are no longer accepted. The
  advisories fixed: `symfony/form` `CVE-2026-151734` and `CVE-2026-149616`.

## 0.3.1-alpha - 2026-12-16

### Security

- `DbalReservationStore::add()` counts the units held by a locking read on MySQL and MariaDB, once the reward's lock is
  taken: in `REPEATABLE READ`, the plain read saw the snapshot of the transaction's first read — or of an enclosing
  transaction — and missed a reservation written meanwhile, so two reservations side by side could exceed the stock or
  the limit per member (audit T-68).
- Requires `tilttek/exchange` 0.4.1-alpha, its latest security release; earlier versions are no longer accepted.
- Requires `tilttek/points` 0.4.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.3.0-alpha - 2026-12-15

### Changed

- The gifts of `tilttek/exchange`: the table `tilttek_exchange_reservation` gains the nullable column `recipient` and
  its index; the application's migration adds them. `DbalReservationStore` counts a gift as its recipient's, lists the
  gifts a member received and writes `erased:member` in place of an erased recipient.
- Requires `tilttek/exchange` 0.4.0-alpha, released beside this version, whose changes it follows; earlier versions are
  no longer accepted.
- Accepts `tilttek/points` 0.4, the minor version its main branch opens, as well as 0.3.

## 0.2.0-alpha - 2026-12-11

### Changed

- `LedgerPointsHold` replaces `SpendingPointsHold` under the `PointsHold` alias: the points of a reservation are a hold
  of the ledger, captured on confirmation and released otherwise, and `held()` counts them.
- The configuration checks that a duration lasts from a fixed instant rather than the system clock, which phil/dev-tools
  0.5 forbids outside a PSR-20 clock.
- Requires `tilttek/points` 0.3.0-alpha, released beside this version, for its holds; earlier versions are no longer
  accepted.
- Requires `tilttek/exchange` 0.3.0-alpha, released beside this version, for its holds; earlier versions are no longer
  accepted.
- The development requirements take `tilttek/points-bundle` 0.3, the minor version of its main branch and no earlier
  one, for `DbalLedger::held()`.
- The alias of the `main` branch is `0.2.x-dev`, the minor version these changes open, so that the packages that require
  0.2 install beside the main branch.

## 0.1.3-alpha - 2026-12-01

### Changed

- The development requirements accept `phil/privacy-bundle` 0.4, the minor version of its main branch and no earlier
  one, so that the package installs on its own beside that bundle.

### Security

- Requires `tilttek/exchange` 0.2.2-alpha, which writes the points and the line of the journal in one transaction and
  counts the allowance again once the points move; earlier versions are no longer accepted.

## 0.1.2-alpha - 2026-11-29

### Security

- `OneConnectionPass` refuses to compile a container whose ledger of points is kept on another connection than the
  exchanges, or in memory while they are kept in the database, and an inventory tagged `tilttek_exchange.connection`
  with another connection or none: the steps of an exchange commit together only on one connection.
- `DbalOfferStore::lockProposer()` and the table `tilttek_exchange_proposer_lock`, one row per member who made an offer,
  named by a SHA-256 hash of their reference: an offer runs in a `DbalTransaction` that updates its proposer's row
  before it counts their offers against the allowance, so that two offers of one member at the same moment can no
  longer both pass it. The row is deleted when the member is erased; a migration creates the table
  (`doctrine:migrations:diff`).
- `Redemptions` and `Transfers` receive the `Transaction`: a transfer and its line of the journal, a reservation settled
  and its refund, commit together or roll back together.

### Changed

- The development requirements accept `phil/privacy-bundle` 0.3, the version published on 2026-11-24, and no earlier
  one, so that the package installs on its own beside the published version of that bundle.

## 0.1.1-alpha - 2026-11-24

### Changed

- The development requirements accept `phil/privacy-bundle` 0.2, its latest published minor version, and no earlier
  one, so that the package installs on its own beside the published version of that bundle.
- Requires the latest minor of each dependency: `doctrine/orm` 3.8, `doctrine/dbal` 4.6, `doctrine/doctrine-bundle` 3.4.

## 0.1.0-alpha - 2026-11-20

### Added

- `ExchangeTables` and `ExchangeSchemaListener`: the catalogue, the reservations with a lock row per reward, the journal
  of transfers, the offers with their items and the holds of the offered items, added to the schema the ORM generates
  for the exchanges' connection.
- `Rows`: the insertion that writes nothing when its key is there — `ON CONFLICT DO NOTHING`, `INSERT IGNORE`,
  `INSERT OR IGNORE` — and the columns read back.
- `DbalCatalog`, `DbalReservationStore`, `DbalTransferLog`, `DbalOfferStore` and `DbalTransaction`: the stores of
  `tilttek/exchange` on a DBAL connection, the stock counted under the reward's lock row, the items held by the primary
  key of their table, and the steps of a trade in one transaction; moments in columns and parameters of the type
  `datetime_utc_immutable`, stored, compared and read back in UTC; tested on SQLite, MySQL 8.4 and PostgreSQL 17.
  `DbalReservationStore::transition()` moves a reservation from the status it is in by an update that names it —
  `paying` to `reserved` once its points are paid, an open status to a settled one —; `discard()` deletes a paying
  reservation, and `due()` returns the paying and reserved reservations past their lifetime.
- The configuration `tilttek_exchange`: the store (`doctrine` or `memory`), the connection, the catalogue
  (`configuration` or `doctrine`) and the rewards, the lifetime of a reservation, the services of the conditions and the
  joining dates, the timezone, transfers and trades with their allowance and their delay for new accounts, the inventory
  and the lifetime of an offer, and the kind of a member's reference; rewards, durations, timezones and missing services
  refused when the container is compiled. The stores in memory are tagged `kernel.reset`.
- `PointsHold`: the contract of the points of a reserved reward — held, confirmed at delivery, released at a
  cancellation, a refusal or the expiry — with the held points and the available balance; `SpendingPointsHold`, its
  implementation on `Points`, spends at once and refunds under the reservation's spending key, as `Redemptions` does.
- `ExchangeServices`: `Redemptions`, the `PointsHold` alias, `Transfers` and `Trades` with their guards, the stores and
  their aliases, the erasure, and the commands and forms when their components are installed.
- `DispatchingAnnouncer`: the exchanges' events dispatched to the application's event dispatcher.
- The commands `tilttek:exchange:expire` and `tilttek:exchange:transfers`.
- `RedeemRewardType`, `TransferPointsType` and `OfferType`: the forms that reserve a reward, give points and make an
  offer or a counter-offer.
- `ExchangePrivacy`: the export and erasure of a member's reservations, transfers and offers for `phil/privacy-bundle`.
- The Flex recipe in `recipe/0.1`: the bundle and `config/packages/tilttek_exchange.yaml`, with transfers and trades
  off.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
