# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/guilds` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.1-alpha.

### Changed

- Requires `tilttek/quests` 0.6, the minor version its main branch opens, and no earlier one.

## 0.2.0-alpha - 2026-12-26

### Added

- `Goals::deliver()` tells again a goal reached that an observer failed on.

### Changed

- A store of the application implements `Contract\GuildStore::handOver()`, which hands a guild over in one write.
- A store of the application implements `Contract\GoalStore::reach()`, `undelivered()` and `markDelivered()`, which keep
  the event of a goal reached until its observers took it.
- An observer may be told the same `GoalReached` again: it handles each goal once, by its key.

### Fixed

- `Guilds::approve()` checks that the guild has room before it takes the request away: a request refused with
  `Refusal::Full` keeps waiting (audit C21).
- `Goals::contribute()` no longer loses a `GoalReached` when an observer fails: every observer is tried, the first
  exception thrown, and the same contribution made again under its key tells the event again (audit C26).

### Security

- `Guilds::erase()` no longer tells the observers the identifier of the member it erases: `Change::Withdrawn` and
  `Change::Left` are told with a null member (audit A5).
- `Guilds::transfer()` hands the guild over in one write: a failure halfway no longer leaves it without a founder, nor
  two transfers at once with two; the transfer that comes second is refused with `Refusal::NotAllowed` (audit C22).

## 0.1.2-alpha - 2026-12-22

### Changed

- The development requirements take `tilttek/leaderboards` 0.4, the minor version published on 2026-12-16, and no
  earlier one.

### Security

- Requires `tilttek/quests` 0.5.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.1-alpha - 2026-12-16

### Changed

- Requires `tilttek/quests` 0.4, the minor version published on 2026-12-15, and no earlier one.
- The development requirements take `tilttek/leaderboards` 0.3, the minor version published on 2026-12-15, and no
  earlier one.

### Security

- `Goals::contribute()` checks membership before giving back a contribution already counted under its key: a former
  member, or anyone else, replaying a known key is refused (`Refusal::NotMember`) and no longer reads the goal's
  total and contributors; a member's replay still answers once the goal is over (audit T-89).
- Requires `tilttek/quests` 0.5.0-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.0-alpha - 2026-11-26

### Added

- `Guild`, `Admission` and `Metadata`: a guild under the application's reference, open or on request, with a name of 1
  to 100 characters, a capacity of 2 to 1000 members — 50 by default — and at most 20 metadata entries.
- `Role`, `Membership` and `JoinRequest`: one founder, administrators and members, each since a moment; requests waiting
  for the founder or an administrator.
- `Guilds`: founding, joining an open guild at once and asking to join a guild on request, withdrawing, approving and
  declining requests, leaving — the founder hands the guild over first —, removing — the founder anyone else, an
  administrator members only —, promoting, demoting, handing the guild over, updating — never below the members it
  holds — and dissolving; nobody removed for being inactive.
- Reading: a guild, a membership, the members by role then arrival, their references for a team or a circle, the
  guilds of a member; erasing a member, a founded guild passed to its earliest administrator or member, or dissolved
  with its only member.
- `Limits`: guilds per member, requests included, waiting requests per guild and open goals per guild, by default 10,
  100 and 10.
- `Goals`, `Goal`, `Contribution` and `GoalProgress`: the group track, a goal of 1 to 1,000,000,000 points an
  administrator opens, before a deadline or not, which members' contributions advance together, counted once under a
  key, until it is reached, closed or past its deadline; the total, the contributors and each member's own share, no
  ranking; points kept when a member leaves or is erased.
- `GuildTeamMembership`: the guilds as the teams of the team quests of `tilttek/quests`; the members' references as the
  circle of `tilttek/leaderboards`, suggested.
- `Contract\GuildStore` and `Contract\GoalStore`, with `Store\InMemoryGuildStore` and `Store\InMemoryGoalStore`.
- `Contract\GuildObserver`, told `GuildChanged` and `GoalReached`, identifiers only.
- Exceptions under one `GuildsException` interface: `GuildRefused` with its `Refusal`, `UnknownGuild` and
  `InvalidGuild`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
