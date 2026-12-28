# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/sets-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.1-alpha.

### Changed

- Requires `tilttek/sets` 0.4, the minor version released with it, and no earlier one.

### Fixed

- `tilttek:sets:deliver` writes "1 completion", and no longer repeats the reference of the holder.

### Security

- `tilttek:sets:deliver` names the class of the exception a handler threw, no longer its message, which may hold
  personal data; `-v` shows it.

## 0.1.0-alpha - 2026-11-27

The first version is 0.1.0-alpha, not yet published.

### Added

- `TilttekSetsBundle` and its configuration: the services of the stores of the definitions and of the completions,
  in memory when none is named; the clock; the backoff of a holder whose delivery failed — first delay, longest delay,
  failures reported —; and the schedule — interval, limit —, which can be disabled.
- The `Sets` service, public, on the application's event dispatcher and the configured backoff.
- The `tilttek:sets:deliver` command: the completions not delivered of the holders waiting the longest, at most
  `--limit`, or every one of the holder `--holder` names; it fails, saying how many were delivered, when a handler
  threw. Registered when `symfony/console` is installed.
- The `DeliverPendingCompletions` message, which carries a limit only, and its handler. Registered when
  `symfony/messenger` is installed.
- The `tilttek_sets` schedule, which sends that message every five minutes by default. Registered when
  `symfony/scheduler` is installed. The bundle prepends `stateful: true` and `process_only_last_missed_run: true` to
  `scheduler.schedules.tilttek_sets` of Symfony 8.2, so that a worker that restarts resumes where the last one stopped,
  sends the runs missed meanwhile as one, and runs under the lock `scheduler_tilttek_sets` of `lock.factory` when that
  service exists; the application's own `scheduler.schedules.tilttek_sets` passes over these options.
