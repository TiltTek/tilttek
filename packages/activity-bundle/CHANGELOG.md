# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/activity-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.3.1-alpha.

### Changed

- Requires `tilttek/activity` 0.2, the minor version its main branch opens, and no earlier one.
- `tilttek:activity:status` says "Positions behind", which is what it measures, and that entries above a missing position
  are not counted until `gap_wait` has passed. A script that reads the title of the column follows.
- `tilttek:activity:import-configuration` says on which side a subscription asks for the members' consent.
- The documentation says what to do with the gestures still queued when a member is erased, and with one sent again whose
  object was that member, and to erase the journal before what was derived from it.

### Fixed

- Two catch-ups of a projection at the same moment, by two requests, two workers or a command, no longer apply the same
  entries twice: `lock_factory` names the Symfony lock factory that keeps them apart, `lock.factory` by default.
  `symfony/lock` is now required. With several servers, give it a store they share.
- The delivery of a webhook whose entry was erased at the end of the journal is no longer retried forever: the
  transport's `max_retries` applies, and each retry waits `gap_wait`.
- `tilttek:activity:catch-up` goes on after a projection fails, names it, and ends with an error.
- The commands write "1 entry applied."

### Security

- The export of a member no longer misses their latest entries when another member was erased, or a transaction rolled
  back, a few seconds before.

## 0.3.0-alpha - 2026-12-29

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings the identifiers to `utf8mb4_bin` and keeps every row. See [Upgrading from
0.2](doc/database.md#upgrading-from-02). On PostgreSQL, there is nothing to run.

### Security

- On MySQL and MariaDB, the journal of `ann` is no longer read, exported or erased with that of `Ann` or `ánn`, and a
  gesture whose key differs from another's by case or accents only is recorded: the tables took the default collation of
  the server, which ignores case and accents. `ActivityTables::configure()` takes the platform of the connection, which
  the schema listener gives.
- On MySQL and MariaDB, the entries of a member or an object are no longer taken for those of an identifier that differs
  by final spaces only, which these databases ignore: the lengths are compared too.

## 0.2.5-alpha - 2026-12-18

### Changed

- Accepts `phil/url` 0.3, the minor version its main branch opens, as well as 0.2.

### Security

- Refuses `symfony/webhook` before 8.2.2 when installed: the package runs it when the application has it, and the
  security releases of Symfony of 2026-12-16 fix the advisories on the earlier versions, which are no longer accepted.
  The advisories fixed: `symfony/webhook` `CVE-2026-149651`.

## 0.2.4-alpha - 2026-12-16

### Changed

- `ActivityWebhooks` puts an `Infrastructure\Webhook\DeliverActivityWebhook` on the bus — the subscription's name and
  the entry's position — instead of a `SendWebhookMessage`; `DeliverActivityWebhookHandler` sends it through the
  Webhook component's `webhook.transport`. Route `DeliverActivityWebhook` to the asynchronous transport in place of
  `SendWebhookMessage`. `ActivityWebhookEvents` decides what a subscription may be told; `ActivityWebhooks` takes it
  in place of the consent and the member kind.
- Requires `phil/url` 0.2, the minor version published on 2026-12-15, and no earlier one.

### Security

- A delivery waiting in the queue no longer leaves after its member withdrew their consent: the handler reads the
  entry again and asks the consents, the members out of play and the erasures again just before sending, and the
  queued message holds neither the member nor the secret. An entry the journal cannot read yet makes the message fail,
  for Messenger to retry it (audit T-19).
- `tilttek:activity:import-configuration` refuses two subscriptions whose names give the same environment variables,
  such as `a-b` and `a_b`, instead of giving a YAML that sends both to the same receiver with the same secret;
  `ActivityConfiguration::toYaml()` throws an `InvalidArgumentException` (audit T-25).
- A member out of play is no longer sent as the object of another member's gesture: the object is sent as null, as
  for a member who did not agree, whatever the subscription's consent (audit T-78).

## 0.2.3-alpha - 2026-12-11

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
