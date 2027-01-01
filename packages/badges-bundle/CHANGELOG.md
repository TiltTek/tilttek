# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/badges-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.5.0-alpha.

**When upgrading**: run the migration that the next `doctrine:migrations:diff` writes, which adds a column to
`tilttek_badges_contribution` and keeps every row: see [Upgrading from 0.4](doc/database.md#upgrading-from-04). Register
the service that a badge with `limit`, `price`, `requestable` or `nominable` needs, or remove the setting, before
deploying: the container no longer compiles without it. See [Configuration](doc/configuration.md#badges). If the code of
a badge in the configuration holds a dash, its awards were kept under the code with an underscore: rename it in the
column `badge` of `tilttek_badges_award` and `tilttek_badges_contribution`, and in the lists of
`tilttek_badges_profile`, or write the underscore in the configuration.

### Security

- Refuses `tilttek/activity-bundle` before 0.3.1-alpha when it is installed, whose export of a member could miss their
  latest entries; earlier versions are no longer accepted.
- A member's requests and nominations leave with their account: when the application registers a
  `Tilttek\Badges\Contract\ClaimStore`, the export lists them, without naming anyone else, and the erasure deletes
  them and takes the member's name out of the decisions they made.
- The export of a member lists the contributions of their activity to the badges, those they have not earned yet
  included, with the code of a hidden badge: the erasure deleted them and the export did not show them.
- The profile is locked while a member changes what they show: a badge hidden in one tab no longer comes back from
  another.

### Added

- The `distinct` criterion of `tilttek/badges` 0.5, whose marks the column `mark` keeps.
- Badges handed out by a QR code at an event: one code per badge, accepted between the dates of its `scan` setting, once
  per member. A visitor creates their account and receives the badge they scanned. Codes that give nothing all have the
  same answer, and are limited. Off by default, under `scan_codes`. See
  [Badges handed out by a QR code](doc/scan-codes.md).

### Changed

- Requires `tilttek/badges` 0.5, the minor version its main branch opens, and no earlier one.
- The development requirements accept `tilttek/activity` 0.2, the minor version its main branch opens, as well as
  0.1.

### Fixed

- The code of a badge with a dash, `met-2027`, is kept as the configuration writes it: it became `met_2027`.
- The settings `limit`, `price`, `requestable` and `nominable` of a badge are refused when the container is compiled if
  the service they need is missing: they were accepted and did nothing, and a badge with a `limit` went to no one.
  `Team` and `Holders` now reach the badges when the application registers them.
- In the overview, each progress bar bears the name of its badge for a screen reader, and a badge earned says so in
  words, in English and in French, no longer by a class or "×2" alone.
- The export of a member says when they allowed each application, under `grants`.

## 0.4.0-alpha - 2026-12-29

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings the identifiers and the codes to `utf8mb4_bin` and keeps every row. It stops if a table holds two identifiers
that differ by final spaces only. See [Upgrading from 0.3](doc/database.md#upgrading-from-03). On PostgreSQL, there is
nothing to run.

### Security

- Refuses `tilttek/activity-bundle` before 0.3.0-alpha when it is installed, where MySQL and MariaDB took two members
  whose identifiers differ by case or accents for one; earlier versions are no longer accepted.
- On MySQL and MariaDB, the badges, the profile and the consents of `ann` are no longer read, replaced, exported or
  erased as those of `Ann` or `ánn`, whose badges an application allowed by `ann` could read: the tables took the
  default collation of the server, which ignores case and accents. `BadgesTables::configure()` takes the platform of the
  connection, which the schema listener gives.
- On MySQL and MariaDB, the badges, the progress, the profile and the consents of `ann` are no longer read, counted,
  exported or erased as those of a member whose identifier differs by final spaces only, which these databases ignore:
  the lengths are compared too. A row whose key is already the other's is refused with `IdentifierTaken`, and theirs
  stays as it is. A projection logs this as an error, skips the award and goes on for the others; correct one of the two
  identifiers, then rebuild it. Any other error still stops it.

## 0.3.4-alpha - 2026-12-26

### Changed

- The development requirements name `phil/bench`, which runs the benchmarks.

### Security

- Refuses `phil/open-badges-bundle` before 0.2 and `phil/open-badges` before 0.7 when installed: the earlier versions
  could show a revoked or altered badge as valid, when a document secured with a Data Integrity proof had keys that say
  something else than what its issuer signed.

## 0.3.3-alpha - 2026-12-22

### Changed

- Requires `tilttek/badges` 0.4, the minor version published on 2026-12-15, and no earlier one.
- The overview of a member's badges has a budget of queries in the tests: one for the awards, then one per criterion
  that reads the activity. The development requirements take `phil/dev-tools` 0.9, which counts them.

### Security

- Refuses `twig/twig` before 3.32.1 when installed: the security release of Twig of 2026-12-21 fixes the advisories on
  the earlier versions, which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`,
  `CVE-2026-156285` and `CVE-2026-156286`.

## 0.3.2-alpha - 2026-11-25

### Security

- `twig/twig` older than 3.31.1 refused, for the security fixes of that version: its sandbox checks the policy in more
  places, and a template can no longer replace the content of a `Markup`.

## 0.3.1-alpha - 2026-11-24

### Changed

- Requires the latest minor of each dependency: `doctrine/orm` 3.8, `doctrine/dbal` 4.6, `doctrine/doctrine-bundle` 3.4,
  `twig/twig` 3.31, `symfony/translation-contracts` 3.8.

## 0.3.0-alpha - 2026-11-15

The return of `BadgeCredentials::issue()` changes.

### Changed

- `BadgeCredentials::issue()` returns the `Phil\OpenBadgesBundle\Application\SecuredCredential` of
  `phil/open-badges-bundle`: its content, a compact JSON Web Token or the JSON of the document with its proof, its
  media type and its file name. `BadgeCredentials::mediaType()` is removed: the media type is the credential's.

### Fixed

- `BadgeCredentials::issue()` issues the badge's award with the highest number, rather than the last award by moment:
  two awards of a repeatable badge sharing a moment, or a badge awarded by hand with an earlier moment than an award of
  the activity, now give the credential of the latest award the member earned.

## 0.2.0-alpha - 2026-11-14

### Changed

- `DbalAwardStore` implements the notices of `AwardStore`: the `notice` column of `tilttek_badges_award` holds
  `awarded` for an award whose event is still due and `revoked` for a withdrawn award whose event is still due. An
  existing table gains the column through the application's next migration.
- `DbalAwardStore::withdraw()` marks the award withdrawn in one conditional statement, whether or not its own event was
  dispatched: an award withdrawn while another process dispatches its `BadgeAwarded` always leaves a `BadgeRevoked`
  due, rather than being deleted with no event left to dispatch.
- `BadgeAwarded` and `BadgeRevoked` are dispatched at least once: a listener that failed is called again when the
  projection is handed the entry again, before the member's next activity, or through `BadgeProjection::deliver()`.
  Listeners must be idempotent.
- The bundle requires `tilttek/badges` `^0.2@dev`, whose notices of `AwardStore` `DbalAwardStore` implements.

### Fixed

- `BadgesPrivacy` implements `Phil\PrivacyBundle\Application\Contract\PersonalDataExporter` and `PersonalDataEraser`,
  the interfaces `phil/privacy-bundle` exposes, and the bundle registers it when they exist: the export and the
  erasure of a member now reach it.

## 0.1.0-alpha - 2026-11-11

### Added

- `DbalProgressStore`, `DbalAwardStore`, `DbalProfileStore` and `DbalGrantStore`, and `Rows`: the four stores of
  `tilttek/badges` on Doctrine DBAL, each row inserted once by a statement that writes nothing when it is already there
  — `ON CONFLICT DO NOTHING`, `INSERT IGNORE`, `INSERT OR IGNORE` —, dates in UTC.
- `BadgesTables` and `BadgesSchemaListener`: the tables `tilttek_badges_contribution`, `tilttek_badges_award`,
  `tilttek_badges_profile` and `tilttek_badges_grant`, added to the schema the ORM generates for their connection.
- `DispatchingObserver`, `BadgeAwarded` and `BadgeRevoked`: the events dispatched when the activity earns a badge or a
  cancellation withdraws one.
- `BadgeCredentials`: the latest award of a member's badge issued as an Open Badges 3.0 credential of
  `phil/open-badges`, its achievement identified by the configured URL and translated in the member's language,
  secured — as a JSON Web Token or with a Data Integrity proof — by the issuer `phil/open-badges-bundle` configures, and
  the media type of what it returns.
- `TilttekBadgesBundle` and its configuration `tilttek_badges`: the store, Doctrine or memory, the connection, the
  timezone of streaks and periods, the badges and their criteria — checked when the container is compiled —, the name of
  the projection, the size of a showcase, the bound of awards one activity brings, the translation domain of the badges'
  texts, the achievement URL of the Open Badges credentials — refused when `phil/open-badges-bundle` is not registered
  —, and the kind of member a data subject stands for. The stores in memory are tagged `kernel.reset`. The projection
  forgets its replay when the kernel resets.
- `BadgesServices`: the stores, the catalog, the evaluator with the application's `Measures` when it defines them,
  `Badges`, and the projection tagged `tilttek_activity.projection`.
- `BadgesExtension` and the templates `@TilttekBadges/showcase.html.twig` and `@TilttekBadges/overview.html.twig`: the
  Twig functions `tilttek_badges_showcase`, `tilttek_badges_overview` and `tilttek_badges_domain`, the title, the
  showcase and the badges shown, and the progress towards each badge, translated in the configured domain.
- `AwardCommand`, `RevokeCommand` and `ListCommand`: `tilttek:badges:award`, `tilttek:badges:revoke` and
  `tilttek:badges:list`.
- `BadgesPrivacy`: the module `tilttek_badges` of `phil/privacy-bundle`, which exports a member's awards, profile and
  consents, and erases them with the contributions of their activity.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
