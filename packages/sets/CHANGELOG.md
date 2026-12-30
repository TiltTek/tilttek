# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/sets` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.4.0-alpha.

### Added

- `SetDefinition::$retired`: the members a set no longer requires, in a new version of it. `Evaluation::$retiredOwned`
  gives those a holder owns, to be shown; no one is told they miss one, and they count in no percentage, no tier and no
  completion. `requiredCount()` gives how many members the set still requires.

### Changed

- The development requirements name `phil/bench`, which runs the benchmarks.

### Removed

- `UtcClock`, deprecated since 0.3.2: symfony/clock's `new Clock(timezone: new DateTimeZone('UTC'))` gives the same
  time; see [Upgrading](doc/upgrading.md#from-03-to-04).

## 0.3.3-alpha - 2026-12-22

### Fixed

- The delay before a delivery is tried again and its claim last the time set around a change of time, when the clock
  runs in a timezone that has one: it was an hour off.

## 0.3.2-alpha - 2026-12-11

### Added

- `Contract\DeliveryClaims`, optional beside the completion store: `claimDelivery()` and `releaseDelivery()`. With a
  store that implements it, `Sets` claims each completion for `Sets::CLAIM_SECONDS` (300) before it dispatches its
  event, passes by a completion another process claimed, and gives the claim back when a handler throws: two processes
  delivering the same completion at once — the schedule beside a `record()`, two workers — tell it once.
  `InMemoryCompletionStore` implements it.

### Deprecated

- `UtcClock`, removed in 0.4: give `Sets`, or any service that takes a PSR-20 clock, symfony/clock's
  `new Clock(timezone: new DateTimeZone('UTC'))`, the clock `Sets` already reads when given none.

## 0.3.1-alpha - 2026-12-08

### Changed

- `Sets` given no clock reads Symfony's global clock, `Clock::get()`, in UTC, no longer the system's: a test that
  freezes it with `ClockSensitiveTrait::mockTime()` freezes the completions too. `symfony/clock` is required.
- `UtcClock` gives the time of `Clock::get()` in UTC.

## 0.3.0-alpha - 2026-11-15

The Symfony integration leaves the library for `tilttek/sets-bundle`.

### Changed

- The Symfony integration under `Tilttek\Sets\Symfony` — the `tilttek:sets:deliver` command, the
  `DeliverPendingCompletions` message and its handler, and the `tilttek_sets` schedule — moves to
  `tilttek/sets-bundle`, which registers them from its configuration. The library has no Symfony dependency, required
  or suggested.

### Added

- `Sets::deliverPending($limit)`: the undelivered completions told again for the holders waiting the longest, at most
  1 to 10 000 holders, without knowing which holders are waiting; a holder whose handler throws holds no one back, and
  the run ends with `Exception\DeliveryFailed`, which carries the counts and the first exception thrown.
- `DeliveryBackoff`, the last argument of `Sets`: a holder whose delivery failed is postponed, the next runs pass it by
  until its delay is over, a delay of one minute after a first failure, doubled after each failure that follows, never
  above one day; a delivery that succeeds forgets the failures. The delays and the number of failures reported are the
  application's.
- `Event\DeliveryKeepsFailing`: told from the third failure in a row of a holder's delivery, with the holder, the
  failures, the moment of the next attempt and what the handler threw; a listener that throws does not stop the run.
- `Contract\PendingDeliveries`, optional beside `Contract\CompletionStore`: the holders with undelivered completions
  and no attempt postponed, the one waiting the longest first, and the failures in a row of each holder, kept,
  postponed and forgotten; `Store\InMemoryCompletionStore` implements it and forgets the failures of an erased holder.
  `Exception\UnsupportedStore` says that a completion store does not.
- Resuming deliveries and the backoff documented.

## 0.2.0-alpha - 2026-11-14

### Changed

- A completion's event can no longer be lost when a handler fails. The store keeps whether each completion was
  delivered: `CompletionStore` gains `undelivered()` and `markDelivered()`, which a store written for 0.1 implements.
  `Sets::record()` tells every undelivered completion of the holder in the set, with the rewards of the version it was
  earned under, and marks each delivered once its event was dispatched without an exception; a handler that throws
  leaves its completion undelivered, the others are told all the same, and the first exception is thrown again at the
  end. A completion is told at least once: the handlers are idempotent.

### Added

- `Sets::deliver()`: every undelivered completion of a holder told again, in every set, to resume after a failure.
- The delivery of the completions documented: at-least-once delivery, idempotent handlers and resuming.

## 0.1.0-alpha - 2026-11-13

### Added

- `SetDefinition`: a version of a set, 1 to 1 000 000, with 1 to 1 000 members named once by a stable identifier in
  the order they are shown, up to 20 tiers checked from the easiest to the hardest, and up to 20 rewards; read from
  and written to arrays and JSON of at most 1 MiB, every fault an `InvalidSet`.
- `Tier`: a number of members owned at a level of 1 to 1 000 or higher — every member by default —, with up to 20
  rewards, so that a set redone at higher levels is one set with one tier per level.
- `Reward`: an opaque reward a set or a tier declares — a kind, a reference and a quantity —, granted by the
  application.
- `Holdings` and `Evaluation`: up to 100 000 members a holder owns, each at its highest level, measured against a set —
  the members owned and missing in the set's order, the percentage rounded down, the tiers reached and the next one.
- `Sets`: versions defined, never rewritten, and defined again without a word when unchanged; a holder's progress
  against the latest version; the completion of the set and of its tiers recorded once with the version they were
  earned under and their moment in UTC, never taken back by a later version; the erasure of a holder.
- `Progress`: the evaluation with the holder's completions, those this call recorded, and whether a completion was
  earned under an earlier version that the holder has not completed since.
- `Event\SetCompleted` and `Event\TierReached`: dispatched once per completion, with the rewards declared.
- `Identifiers`: the shapes of codes and members, and holders referenced by a stable identifier, never by an e-mail
  address.
- `Contract\DefinitionStore`, `Contract\CompletionStore`, `Store\InMemoryDefinitionStore` and
  `Store\InMemoryCompletionStore`: the ports of the stores and their adapters in memory.
- `UtcClock`: the system's clock in UTC, the default clock.
- The fuzz target of a definition and the benchmarks of the largest set.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
