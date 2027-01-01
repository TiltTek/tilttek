# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/kudos` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.1-alpha.

### Changed

- Accepts `tilttek/activity` 0.2, the minor version its main branch opens, as well as 0.1.

## 0.2.0-alpha - 2026-12-26

### Added

- `Contract\KudosNotices`, which keeps the keys of the thanks the observers are still to be told, with
  `Notices\InMemoryKudosNotices` for tests and an application of one process.
- `Kudos::deliver()` tells again thanks an observer failed on, without giving them again.

### Changed

- `Kudos` takes a `Contract\KudosNotices` as its third argument, required, after the clock: the application gives a store
  its processes share.
- An observer may be told the same `KudosGiven` again: it handles each key once.

### Fixed

- `Kudos::give()` no longer loses a `KudosGiven` when an observer fails, or an observer of the journal: every observer is
  tried, the first exception thrown, and the same thanks given again under their key tell the event again; thanks
  withdrawn or erased meanwhile are told to nobody (audit C27).

## 0.1.1-alpha - 2026-11-29

### Security

- `Contract\GiverLock`, the last argument of the constructor of `Kudos`, with `Lock\InMemoryGiverLock` and
  `Lock\SymfonyGiverLock`: the caps are checked and the thanks written under a lock of the giver, so that two requests
  of the same giver at the same instant cannot both pass the daily cap or the limit per receiver. The default lock holds
  within one process; an application served by several processes passes `SymfonyGiverLock` on a store they share, with
  `symfony/lock`, suggested.

## 0.1.0-alpha - 2026-11-26

### Added

- `Kudos`: thanks given by a member to another with one of the application's fixed messages, about an object or not,
  recorded as an activity of the verb `kudos.given` of `tilttek/activity` under an idempotency key — the
  application's, or one made of the giver, the receiver, the message, the object and the giver's day —; thanks given
  again under their key returned without a refusal nor a second event.
- `Refusal` and `KudosRefused`: thanks refused to oneself, to a receiver who declines them, over the giver's daily cap
  counted from midnight in their time zone, and over the limit per receiver in a period, withdrawn thanks counted;
  `refusal()` and `remainingToday()` for a screen to read before giving.
- `Limits`: five thanks a day and three to the same member in seven days by default, each count 1 to 100 and the
  period one hour to 366 days.
- `Message` and `Messages`: the closed list of messages, never a free text, each with a name, a translation key and an
  English text; six default messages, and the application's own added, replaced or taken out.
- Reading: `received()` for the receiver alone and `given()` for the giver, in pages of `Thanks` oldest first,
  withdrawn thanks left out; `givenCount()`, the thanks given by period, the measure of a badge; no total of thanks
  received, no ranking.
- `withdraw()` by the giver and `cancel()` by a moderator, each an entry of its own in the journal; a member erased
  through the journal, the receiver forgotten on the thanks they received.
- `Contract\KudosPreferences`, `Contract\MemberTimeZones` and `Contract\KudosObserver`, with
  `Preferences\AcceptAll` and `TimeZone\SiteTimeZone`; the events `KudosGiven` and `KudosCancelled`, identifiers only.
- Exceptions under one `KudosException` interface: `KudosRefused`, `UnknownMessage` and `InvalidKudos`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
