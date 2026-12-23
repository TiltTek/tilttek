# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/cosplay-contest` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## 0.1.1-alpha - 2026-12-22

### Changed

- Requires `phil/proposal-review` 0.2, the minor version published on 2026-12-18, and no earlier one.

## 0.1.0-alpha - 2026-12-11

### Added

- `Contest` and `Division`: the divisions in the order they go on stage, each with a capacity or none and a stage
  time of 10 to 900 seconds; the registration window, kept in UTC; the entries a person may be part of; the stage
  changeover between two entries. `Division::byExperience()` gives beginner, intermediate and master.
- `Entry` and `PhotoConsent`: 1 to 20 contestants, the character, the work, the seconds on stage, the music handed in
  beforehand, and what the entry allows of its photos; a minor's photos are shown or published only with a
  guardian's consent.
- `Registrations` and `Status`: entries registered in the order they come, waitlisted once their division is full; a
  withdrawal gives the place to the first entry waiting; 5 000 entries at most.
- `RunningOrder` and `Slot`: the order drawn from a seed, each division in one block, with the changeover and a break
  between divisions; an entry moved within its division, or scratched.
- `Jury`: one campaign of phil/proposal-review a division, the contestants as authors; the grid of craftsmanship,
  accuracy and presentation, weighted 3, 2 and 1, and a policy that is not blind and keeps the judges independent.
- `PublicVote`, `Vote` and `PublicVoteResult`: one choice among 2 to 100 entries, counted by phil/poll; the first vote
  of a badge counts, and a contestant never votes for their own entry.
- `Awards`, `Award` and `AwardKind`: best in show, the winner and runner-up of each division, the people's choice;
  entries with the same score share their award.
- `ContestCodec`: the versioned stored forms of registrations and of a running order, each refusal at its place; a
  fuzz target.
- The documentation in `doc/`, one file per topic, indexed by the README, with its French mirrors.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
