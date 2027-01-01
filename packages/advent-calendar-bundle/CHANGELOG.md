# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/advent-calendar-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.4.0-alpha.

### Changed

- **Breaking:** `CalendarType` works on a `CalendarData`, no longer on the `CalendarRecord` itself: a refused form
  changed the record, which any later `flush()` of the request saved. Create the form with `CalendarData::of($record)`,
  then call `applyTo($record)`, or `toRecord()` for a new calendar.

### Fixed

- The documentation installs the recipes of the kit one at a time, from the address of the PHIL UX kit, and says that
  `symfony/http-client` is needed: its command named several at once and a kit the Toolkit does not know, which
  `ux:install` refuses.
- With JavaScript, a refused opening is announced in the language of the page, with the day the box opens or closed: it
  was in English, with the calendar's identifier. A script of yours that read the text of `error` reads `state` instead.
  `symfony/translation-contracts` and `tilttek/advent-calendar` 0.3.1 are now required.

## 0.3.0-alpha - 2026-12-29

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings the identifiers and the codes to `utf8mb4_bin` and keeps every row. It stops if a table holds two identifiers
that differ by final spaces only. See [Upgrading from 0.2](doc/database.md#upgrading-from-02). On PostgreSQL, there is
nothing to run.

### Changed

- The development requirements take `symfony/dom-crawler`, which the functional tests read the pages with.
- The development requirements take `phil/ux-kit-bundle` 0.11, the minor version released with it, and no earlier one.
- The development requirements accept `phil/privacy-bundle` 0.7, the minor version its main branch opens, as well as
  0.6.

### Security

- On MySQL and MariaDB, a box opened by `ann` no longer stands open for `Ann` or `ánn`, who could not open it, and the
  openings of one are no longer exported or erased with the other's: the tables took the default collation of the
  server, which ignores case and accents. `AdventCalendarTables::configure()` takes the platform of the connection,
  which the schema listener gives.
- On MySQL and MariaDB, the boxes opened of `ann` are no longer read, counted, exported or erased as those of a member
  whose identifier differs by final spaces only, which these databases ignore: the lengths are compared too. A row whose
  key is already the other's is refused with `InvalidCalendar`, and theirs stays as it is.

## 0.2.0-alpha - 2026-12-22

### Changed

- The alert of a refused opening takes the `danger` variant of the new `Alert` of `phil/ux-kit-bundle`, which replaces
  `destructive`.
- The development requirements take `phil/ux-kit-bundle` 0.10, the minor version released with it, and no earlier one.
- The page of a calendar has a budget of queries in the tests: one, whatever the number of boxes. The development
  requirements take `phil/dev-tools` 0.9, which counts them.

### Security

- Requires `twig/twig` 3.32.1: the security release of Twig of 2026-12-21 fixes the advisories on the earlier versions,
  which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`, `CVE-2026-156285` and
  `CVE-2026-156286`.
- The column `surprise` of `tilttek_advent_calendar_opening`, nullable, keeps what each box held when it was opened, so
  that a calendar scheduled again reveals nothing ahead of its date: generate the migration with
  `doctrine:migrations:diff`. The member's export holds it. Requires `tilttek/advent-calendar` 0.3.

## 0.1.4-alpha - 2026-12-18

### Changed

- The development requirements take `phil/ux-kit-bundle`, the new name of `phil/ux-kit`, which the suggestions name too.

### Fixed

- Every answer to an opening carries `Vary: Accept`, since the controller chooses between HTML and JSON by that header:
  a shared cache no longer serves one to a request that asked for the other. The redirection after an opening without
  a script is also private and never stored.

## 0.1.3-alpha - 2026-12-16

### Changed

- The development requirements take Symfony UX 3.9 (`symfony/ux-twig-component`), for its hardening of the requests
  the components answer.
- The development requirements accept `phil/privacy-bundle` 0.4, the minor version of its main branch and no earlier
  one, so that the package installs on its own beside that bundle.
- The development requirements take `phil/ux-kit` 0.9, the minor version published on 2026-12-11, and no earlier one.

### Security

- Requires `symfony/form`, `symfony/http-foundation`, `symfony/http-kernel` and `symfony/routing` 8.2.2: the security
  releases of Symfony of 2026-12-16 fix the advisories on the earlier versions, which are no longer accepted. The
  advisories fixed: `symfony/form` `CVE-2026-151734` and `CVE-2026-149616`; `symfony/http-foundation` `CVE-2026-149603`
  (high), `CVE-2026-149628` (high), `CVE-2026-151726` (high), `CVE-2026-149601`, `CVE-2026-149602`, `CVE-2026-149622`,
  `CVE-2026-151222` and `CVE-2026-150267`; `symfony/http-kernel` `CVE-2026-149617` (high), `CVE-2026-149618`,
  `CVE-2026-149623`, `CVE-2026-149630`, `CVE-2026-149636`, `CVE-2026-149646`, `CVE-2026-150097` and `CVE-2026-151743`;
  `symfony/routing` `CVE-2026-149619`, `CVE-2026-149620` and `CVE-2026-149621`.

## 0.1.2-alpha - 2026-11-25

### Changed

- The development requirements accept `phil/privacy-bundle` 0.3 and `phil/ux-kit` 0.6, the versions published on
  2026-11-24, and no earlier ones, so that the package installs on its own beside the published versions.

### Security

- `twig/twig` 3.31.1 or later required, for the security fixes of that version: its sandbox checks the policy in more
  places, and a template can no longer replace the content of a `Markup`.

## 0.1.1-alpha - 2026-11-24

### Changed

- The development requirements accept `phil/privacy-bundle` 0.2, its latest published minor version, and no earlier
  one, so that the package installs on its own beside the published version of that bundle.
- Requires the latest minor of each dependency: `doctrine/orm` 3.8, `doctrine/dbal` 4.6, `doctrine/doctrine-bundle` 3.4,
  `twig/twig` 3.31, `symfony/ux-twig-component` 3.8, `symfony/service-contracts` 3.8.

## 0.1.0-alpha - 2026-11-20

### Added

- The configuration: the store, the connection, the entity manager, the member resolver, the layout, the kit's
  subdirectory, the celebration, the calendars and the kind of a member's reference for `phil/privacy-bundle`.
- `MemberResolver`, `NoMember` and `Members`: the current member as a stable reference, never an e-mail address.
- `CalendarCatalogue`, `ConfiguredCalendars` and `Calendars`: the calendars of the configuration, checked when the
  container is built, before those of the database.
- `CalendarRecord`, `DoctrineCalendarCatalogue` and the forms `CalendarType` and `SurpriseType`: the calendars a site
  edits through the ORM, each checked by the library when it is submitted and when it is read.
- `DbalOpeningStore` and its table, added to the schema the ORM generates by `OpeningsSchemaListener`, with a primary
  key that makes an opening happen once and a `delivered` column that keeps an opening's `BoxOpened` due until it was
  dispatched without an exception; `InMemoryOpenings` for tests. The bundle requires `tilttek/advent-calendar`
  `^0.2@dev`, whose `OpeningStore` keeps the delivery of each opening.
- The screen of a calendar and the opening of a box, built of the kit's recipes `Card`, `Badge`, `Button` and `Alert`,
  working without JavaScript, in English and French; a refused opening answers 409 with its reason.
- `Celebrations` and `CelebrationListener`: the first opening `BoxOpened` tells, celebrated by the kit's `Celebration`.
- The Stimulus controller `tilttek--advent-calendar--boxes`, which opens a box in the background, moves the focus to it
  and announces it.
- The commands `tilttek:advent-calendar:list`, `tilttek:advent-calendar:show` and `tilttek:advent-calendar:check`.
- `AdventCalendarPrivacy`: a member's export and erasure for `phil/privacy-bundle`.
- The Twig function `advent_calendar_kit()`.
- The Symfony Flex recipe, in `recipe/`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
