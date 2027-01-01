# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/larp-checkin` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.0-alpha.

### Added

- `SiteRegister` takes the instant the gates of the game open, `$opensAt`: a participant whose last entry is of an
  earlier game, under the same credential, is no longer on the safety list nor in the attendance an award reads. One the
  ledger still has inside from then, and whom a gate of this game turned away, is to verify. Without it, nothing
  changes.
- `Progression\ExperienceJournal` writes an award to the journal of `tilttek/activity`, which `tilttek/progression`
  reads: one activity for each participant and game, never twice, and `cancel()` takes back one participant's alone.
  `Progression\ExperienceSubjects`, which the application implements, gives the member and the character of each
  participant, and `Progression\ExperienceReport` names those left to settle. Both packages are suggested, not required.

### Changed

- Requires `phil/checkin-bundle` 0.6.1, its latest security release; earlier versions are no longer accepted.
- The development requirements name `phil/resource`, the references of the accounts the tests write awards for.
- The development requirements accept `tilttek/activity` 0.2, the minor version its main branch opens, as well as
  0.1.

## 0.1.4-alpha - 2026-12-29

### Changed

- Requires `phil/checkin` 0.4 and `phil/checkin-bundle` 0.6, and no earlier ones: the first says when a presence is
  to verify, and the desk of the second warns the team when such a participant comes in. **Add the targets `toConfirm`
  and `confirm` to the page of your gates**: see [A presence to verify](doc/on-site.md#a-presence-to-verify).

### Fixed

- The safety list keeps a participant who came back before their exit, scanned offline, was synchronised:
  `SiteRegister::onSite()` left them out while they were on the site. `Presence::$toVerify` says that they are to
  verify, for the screen to show it, and `Presence::mayBeOnSite()` is the rule of the list.
- A participant inside whose exit was refused, their badge revoked or the gate not theirs, is to verify too: they may
  have left all the same.
- `EntryRulebook`, `EntryRules` and `ExperienceAward` are read back whatever the order of their keys. The `jsonb` of
  PostgreSQL and the `JSON` of MySQL give them back in their own, and the form was refused.
- [On the site](doc/on-site.md) says what the safety list asks of the gates: the credential of the site read at the
  gates of the site alone, its identifier kept when a badge is printed again, and what the team notes of an exit
  refused.

## 0.1.3-alpha - 2026-12-26

### Changed

- Accepts `phil/checkin-bundle` 0.5, the minor version its main branch opens, as well as 0.4.

## 0.1.2-alpha - 2026-12-22

### Changed

- Requires `phil/checkin` 0.3 and `phil/checkin-bundle` 0.4, the minor versions published on 2026-12-18, and no earlier
  ones.
- The development requirements take `tilttek/quiz` 0.2, the minor version published on 2026-12-18, and no earlier one.

### Security

- Requires `tilttek/larp-rules-quiz` 0.1.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.1-alpha - 2026-12-16

### Changed

- Requires `phil/checkin` 0.2 and `phil/checkin-bundle` 0.3, the minor versions published on 2026-12-15, and no earlier
  ones.

### Security

- Requires `phil/checkin-bundle` 0.3.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.0-alpha - 2026-12-11

### Added

- `Participant` and `Role`: who holds a credential of the game, with identifiers of 1 to 128 printable ASCII
  characters, a role, a faction of 1 to 40 characters without quote nor backslash or none, being of age and the
  waiver; `Contract\Roster` and `Store\InMemoryRoster`, a credential and a participant each once.
- `LarpAttributes`: what the entry rules read of a participant, with the clearance of tilttek/larp-rules-quiz on the
  current rules; every key for a credential of no one. `CheckinBundle\LarpCredentialAttributes`: the
  `CredentialAttributes` of phil/checkin-bundle, under `attributes['larp']`, the attributes of another service kept
  beside.
- `EntryRules`: the rules quiz, the waiver, being of age, some roles and 1 to 20 factions, written as an
  ExpressionLanguage rule of 1 000 bytes at most; `refusals()` in agreement with it; `EntryRefusal` and its
  explanations.
- `EntryRulebook`: the rules of up to 100 checkpoints; `CheckinBundle\RulebookAdmissionRules`: the bundle's
  `AdmissionRules`; `EntryDesk`: why a credential may not pass a
  checkpoint.
- `SiteRegister` and `Presence`: the safety list, the attendance by role and every presence, read from the ledger of
  phil/checkin 500 credentials at a time, for a roster of 20 000 participants at most.
- `AttendanceAwards` and `ExperienceAward`: 1 to 10 000 points to everyone of the roles named who came, players by
  default, with the author, a reason of 500 characters on one line and the instant in UTC; `AwardRefused` for an award
  to no one.
- The stored forms of the rulebook and of an award, version 1, every key exact, the place of each refusal named.
- `Exception\LarpCheckinExceptionInterface`, `InvalidLarpCheckin` and `AwardRefused`.
- The fuzz target `entry-rules`, and the benchmark of a game of 5 000 participants.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
