# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/table-presence` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.1-alpha.

### Fixed

- A break and the timeout of a connection last the time set around a change of time, when the clock runs in a timezone
  that has one: it was an hour off.

## 0.2.0-alpha - 2026-12-18

`View\PresenceView` loses `$version`, and its `toArray()` the `version` key.

### Security

- `Presence::view()` gave the table's version, which every heartbeat raises, those of a member hidden from the viewer
  or who blocked them included: a viewer who saw it rise while nothing they were shown changed knew that member was
  there. The view no longer holds a version; a page that needs to tell a change compares the views themselves (audit
  T-73).

## 0.1.0-alpha - 2026-11-29

### Added

- `Table`, `Member`, `Connection` and `PresencePolicy`: a table of 1 to 40 members in order, each with a role — game
  master, assistant, player or observer —, who sees them, what they say of themselves and when they expect to be back
  from a break, up to 16 connections with their last heartbeat, their last contact and whether the table heard they
  arrived; a heartbeat timeout of 5 to 600 seconds, a grace delay of 0 to 600 seconds and 1 to 16 connections a
  member keeps, bounded and checked.
- `Presence`: a table opened with its members and its status, read from a PSR-20 clock; it keeps no state between
  calls.
- `Presence::admit()` and `remove()`: a member admitted last, or removed with their presence, never the last one.
- `Presence::connect()` and `disconnect()`: a connection counted live at each heartbeat, the one seen the longest ago
  dropped past the most connections, the member counted once across tabs and told arrived once per stay, kept through
  the grace delay after their last connection closes.
- `Presence::sweep()`: the connections past their timeout dropped and the members whose grace delay is over told gone,
  here again at their next stay; a sweep where nothing is over keeps nothing.
- `Presence::setAvailability()`: here, away, or on a break with 1 to 240 minutes until the expected return, chosen by
  the member.
- `Presence::setVisibility()` and `Contract\BlockList`: a member shown to the table, to the game master and assistants,
  or to nobody, and offline to whoever they blocked, never shown as hidden.
- `Presence::setStatus()`: the table gathering, playing, paused or on a break, with a label of up to 80 characters
  without control or format characters.
- `Presence::forget()` and `close()`: a member's presence erased, their role and visibility kept, and the table closed
  with every presence erased, changing no more.
- `Presence::view()`, `View\PresenceView` and `View\MemberPresence`: each member's state as one member of the table may
  see it, the seconds until a return from a break, the viewer's own live connections, the members present, never the
  moment of a last connection; `Presence::online()` for the server's own rules.
- The events `TableOpened`, `MemberAdmitted`, `MemberArrived`, `MemberLeft`, `AvailabilityChanged`,
  `VisibilityChanged`, `PresenceForgotten`, `MemberRemoved`, `TableStatusChanged` and `TableClosed`, by identifiers
  only, told once to a `Contract\PresenceObserver`.
- `Contract\PresenceStore`, kept at a version, and `Store\InMemoryPresenceStore` for tests.
- The exceptions `InvalidPresence`, `PresenceRefused`, `PresenceNotFound` and `PresenceConflict`, under
  `PresenceException`.
- A benchmark of the view and the sweep of a full table, and of 1 000 heartbeats.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
