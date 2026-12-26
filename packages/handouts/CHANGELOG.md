# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/handouts` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.3.0-alpha.

`Contract\HandoutStore` has a new method, which a store of the application must implement, and `Change` a new case,
`Expired`, which a `match` over its cases must handle.

### Added

- Reveals of a limited time: `Handouts::reveal()` and `stage()` take `forSeconds`, 1 to `Handouts::MAX_SECONDS`, 30
  days. From the moment the time is up, `canSee()`, `visibleTo()`, `unseen()`, `audience()` and `markSeen()` no longer
  know the reveal, without any other call. A staged reveal counts its time from its release.
- `Disclosure::$until` and `isOver()`, `StagedReveal::$forSeconds`, and `Visible::$until`, the moment a screen hides the
  handout.
- `Handouts::clearExpired()`: clears the reveals whose time is up, in batches, each told as `Change::Expired`.
- `Contract\HandoutStore::removeExpired()`, which `Store\InMemoryHandoutStore` implements.

## 0.2.0-alpha - 2026-12-18

`Change` has a new case, `Withdrawn`, which a `match` over its cases must handle.

### Added

- `Change::Withdrawn`: a staged reveal withdrawn on its release, the handout revealed to as many audiences as the limit
  allows, told apart from `Change::Unstaged`, which `unstage()` tells.

### Security

- `cue()` and `releaseDue()` check the limit of audiences again before revealing: staged reveals and disclosures were
  bounded apart, so a handout could end up revealed to twice `Limits::$audiencePerHandout` audiences. A staged reveal
  that would overflow the limit is withdrawn, told as `Change::Withdrawn`, and leaves its place in the batch to the next
  one; revealing again to an audience already revealed to stays allowed (audit T-53).

## 0.1.0-alpha - 2026-11-26

### Added

- `Handout`: a handout of a table under the application's reference, with a title of 1 to 150 characters and a text of
  1 to 20,000 characters, attachments, or both, and a revision that each edit raises.
- `Attachment`: a file of the application's storage named by its reference, with its media type and a description of 1
  to 500 characters; at most 50 distinct files per handout.
- `MediaTypes`: the media types an attachment may have — by default PNG, JPEG, WebP, AVIF and GIF images, PDF, MP3 and
  Ogg sounds, MP4 and WebM videos and plain text, SVG left out —, 1 to 100 chosen by the application.
- `Handouts`: creating, editing and removing a handout and reading a table's handouts; revealing to an `Audience` —
  everyone at the table or 1 to 500 players — and concealing again; `canSee()` and the audience as `Disclosure`
  entries; staging a reveal on a `Trigger`, at a moment or on a cue, as `StagedReveal` entries, withdrawing them,
  `releaseDue()` for the application's scheduler and `cue()` during play; erasing a player from every table. The
  application decides who may act and passes the acting reference, which the events carry.
- `Sighting`, `Visible` and `Freshness`: what each player has opened, at which revision and when; the handouts a player
  sees, the earliest revealed first, unseen, outdated or seen; the handouts they have not opened at their current
  revision.
- `Limits`: handouts per table, attachments per handout, audiences per handout and reveals per release or cue, by
  default 200, 10, 50 and 100.
- `Contract\HandoutStore`, with `Store\InMemoryHandoutStore`.
- `Contract\HandoutObserver`, told `HandoutChanged` with its `Change`, identifiers only.
- Exceptions under one `HandoutException` interface: `HandoutRefused` with its `Refusal`, `UnknownHandout` and
  `InvalidHandout`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
