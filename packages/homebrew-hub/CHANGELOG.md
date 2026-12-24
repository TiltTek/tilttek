# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/homebrew-hub` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.1-alpha.

### Security

- Requires `tilttek/table-rules` 0.1.2-alpha, its latest security release; earlier versions are no longer accepted.

## 0.2.0-alpha - 2026-12-18

`Subscription::adopting()` takes the rules the release brought, and a store of
subscriptions keeps them.

### Security

- `Adoption` replaced or took out, on an adoption or a drop, every rule whose identifier started with that of the
  homebrew and a dot: the rules the table named so itself, and those of a homebrew whose identifier extends it — `grit`
  and `grit.ty` —, were lost. `Subscription::$rules` now keeps the identifiers of the rules the adopted release brought,
  and only those are replaced or taken out; a release that brings a rule of the identifier of one the table holds and
  the subscription did not bring is refused with `HomebrewRefused` (audit T-35).

### Changed

- `Subscription` takes and gives `rules`, up to 200 identifiers, and `toArray()` holds them;
  `Subscription::adopting()` takes them as its fourth argument. A `Contract\SubscriptionStore` keeps them with the
  subscription.

## 0.1.1-alpha - 2026-12-08

### Security

- Requires `tilttek/table-rules` 0.1.1-alpha, which no longer accepts the versions of `tilttek/rpg-systems` before its
  security fix; earlier versions are no longer accepted.

## 0.1.0-alpha - 2026-11-29

### Added

- `Draft`: what an author publishes — a title, a summary, up to 10 tags, a licence and the content of a version of
  `tilttek/table-rules` — bounded and checked, the identifier of a rule at most 79 characters; `Draft::fromRelease()`
  starts one from a release.
- `Release`, `Homebrew` and `Origin`: a homebrew of up to 50 releases, never changed once published, the credit of up to
  10 homebrews it remixes, the original first, up to 10 000 members who endorse it, its retirement and its version.
- `Licence`: the Creative Commons 4.0 licences, the public domain and all rights reserved, their SPDX identifiers, and
  the licences a remix by someone else may take — none after a no-derivatives licence, the same after a share-alike one,
  a non-commercial one after a non-commercial one.
- `HomebrewHub`: a homebrew published with its release 1, then the next releases by its author alone, the latest
  release again refused, a release of a remix kept to the licence of its source; a remix of a release that credits its
  source and lineage; endorsements given once and withdrawn, never by the author; a homebrew retired for good; the
  differences between two releases; it keeps no state between calls and reads a PSR-20 clock.
- `HomebrewSearch`, `SearchOrder` and `View\HomebrewCard`: homebrews found by game system, tag and author, retired or
  not, the most endorsed or the most recently released first, 1 to 100 a page, as plain data.
- `Adoption` and `Subscription`: a release adopted into a table's rules, its rules under the identifier of the homebrew
  beside the table's own, another release in their place, the variants joined, the game system taken or checked, every
  player asked again; a homebrew dropped and its rules taken out; up to 20 homebrews a table; the table's rules and the
  subscription kept in one `Contract\Transactions`.
- `View\SubscriptionView` and `View\SubscriptionState`: the homebrews a table follows, up to date, with an update and
  what it changes, or retired.
- `Codec\DraftJson`: a draft as a JSON document of a named and versioned format, read back within 512 KiB, every key and
  type checked, and its fuzz target.
- The events `ReleasePublished`, `HomebrewRemixed`, `HomebrewEndorsed`, `EndorsementWithdrawn`, `HomebrewRetired`,
  `HomebrewAdopted` and `HomebrewDropped`, by identifiers only, told once to a `Contract\HomebrewObserver`.
- `Contract\HomebrewStore` and `Contract\SubscriptionStore`, kept at a version, `Store\InMemoryHomebrewStore`,
  `Store\InMemorySubscriptionStore` and `Store\NoTransactions` for tests.
- The exceptions `InvalidHomebrew`, `HomebrewRefused`, `HomebrewNotFound` and `HomebrewConflict`, under
  `HomebrewException`.
- A benchmark of a search among 1 000 homebrews, of the update a table sees and of a draft document read.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
