# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/check-in-rewards` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.0-alpha.

**When upgrading**: rebuild the projections of the badges and the quests whose criteria come from
`AttendanceCriterion`, with `tilttek:activity:rebuild`, after the migrations of `tilttek/badges-bundle` 0.5 and
`tilttek/quests-bundle` 0.6. A badge received by mistake is withdrawn by the rebuild.

### Changed

- **Breaking:** `toBadgeCriterion()` and `toQuestStep()` write a `distinct` criterion on `attendance.recorded`, which
  `tilttek/badges` 0.5 and `tilttek/quests` 0.6 read; earlier versions are refused.
- The development requirements ask for `phil/checkin-bundle` 0.6.1, which carries a security fix, and no earlier version.
- Accepts `tilttek/activity` 0.2, the minor version its main branch opens, as well as 0.1.

### Fixed

- The attendance criteria count the admissions of their period, then the different sessions, days, places or weeks: the
  order the scans arrive in no longer matters, and without an event a place seen at two events counts once.
- The summary of a member's attendance without an event counts once a day or a place seen at two events.
- The guide says that the weeks of a summary are those of every event.

## 0.1.3-alpha - 2026-12-29

### Changed

- The development requirements accept `phil/checkin-bundle` 0.5, the minor version its main branch opens, as well as
  0.4.
- Accepts `phil/checkin` 0.4 and `phil/checkin-bundle` 0.6, the minor versions released with it, as well as the earlier
  ones.

## 0.1.2-alpha - 2026-12-22

### Changed

- The development requirements take `tilttek/quests` 0.5, the minor version published on 2026-12-16, and no earlier one.
- The development requirements take `phil/checkin-bundle` 0.3.1-alpha, the patch version published on 2026-12-16,
  and no earlier one.
- Requires `phil/checkin` 0.3, the minor version published on 2026-12-18, and no earlier one.

## 0.1.1-alpha - 2026-12-16

### Changed

- The development requirements take `tilttek/quests` 0.4, the minor version published on 2026-12-15, and no earlier one.
- Requires `phil/checkin` 0.2, the minor version published on 2026-12-15, and no earlier one.
- The development requirements take `phil/checkin-bundle` 0.3, the minor version published on 2026-12-15, and no earlier
  one.

## 0.1.0-alpha - 2026-11-26

### Added

- `AttendanceRecorder`, called with a scan's identifier from a listener of the `CheckInRecorded` event of
  `phil/checkin-bundle` or from a message: an admission — outcome admitted, no conflict —, read as the check-in ledger
  of `phil/checkin` keeps it, recorded once in the journal of `tilttek/activity`
  under the scan's identifier, with the first admission of the member to the session, on the day, at the place and in
  the week, each once under a key drawn from what makes it unique; days and ISO weeks in the event's timezone; a
  moment never later than the server's reception.
- `Contract\PresenceResolver` and `Presence`: what the application says of a check-in — member, session, event, place,
  track, timezone —, null for an admission that rewards no one, such as an erased member.
- `AttendanceVerbs`: the verbs the library records, and their pattern `attendance.*`.
- `AttendanceCriterion`: sessions — a convention passport —, every day of an event, distinct places, one place
  discovered and weeks attended without penalty for a week missed, written for the `CriterionReader` of
  `tilttek/badges` and the `QuestReader` of `tilttek/quests`.
- `AttendanceReader` and `AttendanceSummary`: a member's distinct sessions, days, places and weeks, read by that member
  only; no ranking of attendance.
- `Exception\CheckInRewardsException`, `InvalidPresence`, `InvalidCriterion` and `AccessDenied`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
