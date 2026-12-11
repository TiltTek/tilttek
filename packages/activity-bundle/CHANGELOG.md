# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/activity-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.3-alpha.

### Added

- `rules`: what the journal trusts of each verb, by pattern — `source`, `min`, `max`, `measure`, `max_step` —, checked
  when the container is compiled.
- `out_of_play` and the tag `tilttek_activity.out_of_play`: the members who earn nothing and appear in no ranking,
  given to the `Journal` and the `Projector` through the public `OutOfPlay` service.
- `webhooks`: subscriptions told of the gestures of chosen verbs, sent by `Infrastructure\Webhook\ActivityWebhooks` as
  signed `SendWebhookMessage`s of Symfony's Webhook component on a Messenger bus, with a body of identifiers that
  follows Standard Webhooks; each member's consent asked through `WebhookConsent`, which no one gives by default.
- `tilttek:activity:export-configuration` and `tilttek:activity:import-configuration`: the verbs, rules and
  subscriptions carried from a test site to the live one as JSON; the import lists the differences, gives the YAML
  that declares the same, and fails on a difference with `--check`.
- `DbalActivityLog::highestQuantity()`.
- `symfony/remote-event`, `symfony/webhook` and `symfony/yaml` in the development requirements, the last two suggested.

### Changed

- Requires `tilttek/activity` 0.1.2.

## 0.2.2-alpha - 2026-12-08

### Changed

- `DbalActivityLog` given no clock ages a gap on Symfony's global clock, `Clock::get()`, no longer on the system's.
  `symfony/clock` moves from the development requirements to the requirements.

### Fixed

- `tilttek:activity:rebuild --since` reads a date without an offset in UTC, the time zone of the journal, no longer in
  PHP's: under America/Toronto, `--since=2026-11-02` left out the entries of the first five hours of that day.

## 0.2.1-alpha - 2026-11-24

### Changed

- Requires the latest minor of each dependency: `doctrine/orm` 3.8, `doctrine/dbal` 4.6, `doctrine/doctrine-bundle` 3.4.

## 0.2.0-alpha - 2026-11-14

### Changed

- `DbalActivityLog` waits for a position taken by a transaction not yet committed: `read()` hands no entry past a
  missing position, and `lastPosition()` is the position below it, until the entry above it was written `gap_wait`
  ago, so that a catch-up no longer moves a checkpoint past an entry committed later. It takes a clock and the wait.
- `DbalActivityLog::append()` and `cancel()` read the entry already there before inserting: a gesture recorded again
  takes no position.
- `MessengerProjections` implements `ResumableObserver`: an entry recorded or cancelled again sends its message again
  to each projection still before it, the projector given, so that a message lost after the entry was written is made
  up by the repeated request.
- The bundle requires `tilttek/activity` `^0.1.1@dev`, whose `ResumableObserver` `MessengerProjections` implements.

### Added

- The `gap_wait` option, `PT10S` by default.

### Fixed

- `ActivityPrivacy` implements `Phil\PrivacyBundle\Application\Contract\PersonalDataExporter` and `PersonalDataEraser`,
  the interfaces `phil/privacy-bundle` exposes, and the bundle registers it when they exist: the export and the
  erasure of a member now reach it.

## 0.1.0-alpha - 2026-11-11

### Added

- `DbalActivityLog`: the journal on Doctrine DBAL, each entry written once by `ON CONFLICT DO NOTHING`, `INSERT IGNORE`
  or `INSERT OR IGNORE` and read back, filters in SQL with verb prefixes compared by `SUBSTRING`, totals without the
  cancelled activities, erasure in one transaction, dates in UTC, rows that do not read refused.
- `DbalCheckpoints`: the checkpoint of each projection, updated or inserted, a lost insert race updated.
- `ActivityTables`: the tables `tilttek_activity_entry` — an auto-increment position, a unique index on the
  idempotency key and the kind, indexes on the member, the object and the verb with the moment — and
  `tilttek_activity_checkpoint`; `ActivitySchemaListener` adds them to the schema the ORM generates for the journal's
  connection.
- `TilttekActivityBundle`, alias `tilttek_activity`: the store (`doctrine` or `memory`), the DBAL connection, the
  declared verbs, checked when the container is compiled, the batch size, how the projections follow the journal —
  `live` in the request by default, `messenger` or `manual` —, the bus of their messages, the window a gesture's moment
  must fall in (`dates.past`, `dates.ahead`) and the kind of a member reference. The journal and the checkpoints in
  memory are tagged `kernel.reset`.
- Services: `Journal` with the application's clock, the declared verbs and the observers tagged
  `tilttek_activity.observer`; `Projections` from the services tagged `tilttek_activity.projection`; `Projector`;
  `LiveProjections`; projections and observers autoconfigured by their interfaces.
- `MessengerProjections`, `CatchUpProjection` and `CatchUpProjectionHandler`: the projections kept up to date out of
  the request, a message per projection and entry carrying the projection's name and the entry's position only, the
  journal as outbox and the checkpoints as inbox, so that a message lost is made up and a message handled twice applies
  nothing.
- Commands `tilttek:activity:catch-up`, `tilttek:activity:rebuild` (with `--since`) and `tilttek:activity:status`, when
  the Console is installed.
- `ActivityPrivacy`: the export and the erasure of a member's activity for `phil/privacy-bundle`, when it is installed.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
