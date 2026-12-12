# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/cosplay-progress` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## 0.1.0-alpha - 2026-12-11

### Added

- `Project`: the log of one costume — its owner, the character, the work, the reference followed, who sees it, its
  budget, its convention, its steps, its expenses, the material it took, its contest entry —; private when it
  starts; finished once every step is done, after which only who sees it, its reference and its contest entry
  change. `progress()`, `spent()`, `remaining()`, `isOverBudget()`, `daysLeft()`, `isLate()`, `isVisibleTo()`,
  `timeline()` and `buildPhotos()`.
- `Step` and `StepStatus`: planned, in progress, done, reopened; the instants kept in UTC; notes of 4 000 characters
  and 50 photos at most. `Photo`: the upload, the instant it was taken, a caption.
- `Visibility`: private, friends, public; `Progress`: the steps done, in progress and in all, the share done rounded
  down.
- `Budget` and `Expense`: an ISO 4217 currency, the amount planned in the minor unit or none, the expenses in that
  currency; the currency stays once the project holds expenses.
- `Stash`, `Material` and `MaterialUse`: the materials of a maker, 1 000 at most, counted in whole units of the unit
  the maker chooses; restocked and taken, never below zero; `Project::useFrom()` records the use and takes it from
  the stash of the owner.
- `Target`: the convention a costume is due for, its deadline in UTC, the whole days left.
- `ProgressCodec`: the versioned stored forms of a project and of a stash, each refusal at its place; a fuzz target
  and a benchmark.
- The documentation in `doc/`, one file per topic, indexed by the README, with its French mirrors.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
