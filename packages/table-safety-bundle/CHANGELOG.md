# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/table-safety-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.5.1-alpha.

### Fixed

- After an installation, the Stimulus controller of the signals was never loaded: each new signal waited for the page to
  be reloaded. Symfony Flex now enables the controller, which the keyword `symfony-ux` tells it to do; StimulusBundle
  gives it the name the pages use, `tilttek--table-safety--signals`, instead of `tilttek--table-safety-bundle--signals`;
  and the bundle adds its `assets/src` directory to AssetMapper. See
  [The controller of the signals](doc/upgrading.md#the-controller-of-the-signals).
- The documentation installs the recipes of the kit one at a time, from the address of the PHIL UX kit, and says that
  `symfony/http-client` is needed: its command named several at once and a kit the Toolkit does not know, which
  `ux:install` refuses.

## 0.5.0-alpha - 2026-12-29

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings the identifiers and the codes to `utf8mb4_bin` and keeps every row. It stops if a table holds two identifiers
that differ by final spaces only. See [From 0.4 to 0.5](doc/upgrading.md#from-04-to-05). On PostgreSQL, there is nothing
to run.

### Security

- On MySQL and MariaDB, the lines and veils, the session zero and the stars and wishes of `ann` are no longer read,
  replaced, exported or erased as those of `Ann` or `ánn`: the tables took the default collation of the server, which
  ignores case and accents. `TableSafetyTables::configure()` takes the platform of the connection, which the schema
  listener gives.
- On MySQL and MariaDB, the lines and veils, the session zero, the stars and wishes and the place at the table of `ann`
  are no longer read, counted, exported or erased as those of a member whose identifier differs by final spaces only,
  which these databases ignore: the lengths are compared too. A row whose key is already the other's is refused with
  `InvalidAnswer`, which the forms show as an error, and theirs stays as it is.

## 0.4.0-alpha - 2026-12-26

The answers gain a place in the database, which takes a migration; the renewal of a subscription is a `POST` with a CSRF
token; and `symfony/rate-limiter` is required: see `doc/upgrading.md`.

### Security

- Purging the oldest stars and wishes of a session, or erasing a participant, closed up the groups of the summary and
  showed the anonymous stars and wishes of the participant who waited for a group. Their place is now kept, without the
  reference or the text, until the session is purged whole; the erasure report says `redacted`.
- The answers are taken in the order the store received them, in the columns `place`, `agreement_place` and
  `pact_place`: two answers of the same second, or a participant who answered the session zero long before their lines
  and veils, could change a summary already shown by the answers of one person, and tell whose they were.
- The buttons of the signals say whether the name of who raises one is shown, and to whom, and send what they said: a
  signal raised from a page that said it was anonymous stays so when the game master has since chosen named signals.
- The table's screen no longer receives the discreet signals from the feed when the game master opens it: `GET
  /table-safety/{table}/signals` gives them only with `game-master=1`, which the game master's screen sends.
- The address a participant returns to after a signal no longer holds its kind, such as `raised=not-okay`, which stayed
  in the browser's history and the server's log.
- Requires `symfony/rate-limiter`: without it, the cadence of the signals and the answers to a check-in had no limit,
  and nothing said so.
- `/table-safety/{table}/subscription`, which sets the authorization cookie of the hub, takes a `POST` with a CSRF token
  rather than a `GET`.
- Requires `tilttek/table-safety` 0.6.0-alpha, its latest security release; earlier versions are no longer accepted.

### Changed

- `cadence.answers` is 2 by default rather than 1: a participant may change their mind once. Both answers count, since
  an anonymous answer cannot be replaced.
- The pages of the alerts follow one another by the last alert shown, `?waiting=<identifier>`, rather than by number.
- The game master's screen reads the feed every 30 seconds beside the hub, since another screen of the same browser may
  take its discreet signals away (`doc/real-time.md`).
- The development requirements take `phil/ux-kit-bundle` 0.11, the minor version released with it, and no earlier one.
- The development requirements accept `phil/privacy-bundle` 0.7, the minor version its main branch opens, as well as
  0.6.

### Fixed

- After the game master changed the questions of the session zero, a participant who had answered one that went could no
  longer save anything: every attempt was answered 422. The form is now filled with the answers the questions still
  take.
- A question the game master writes has a key made of its words rather than of its rank: a new question no longer takes
  the answers given to the one it replaces. A question the application wrote keeps its options when the settings are
  saved.
- A session zero sent from a page opened before the game master changed the questions is no longer saved under the new
  ones: it is shown again, saying why.
- The export says to what question of the game master each answer was given.
- Rewording or removing a theme no longer loses the lines, veils and levels given to it at the next answer saved: they
  are shown last, to keep or to take back. Two long themes with the same beginning no longer take the same key.
- A page of the alerts no longer skips any when others are seen meanwhile in another window.
- Signals received together are announced together to screen readers, rather than the last alone, and a screen that was
  left no longer goes on renewing its subscription.
- A session zero refused by the library says so in the language of the page, rather than with the English text of the
  exception.

## 0.3.1-alpha - 2026-12-22

### Changed

- The screens follow the new `Button` and `Alert` of `phil/ux-kit-bundle`: the signals `x-card`, `open-door` and
  `not-okay` and the alert of a check-in that needs attention are in `danger`, which replaces `destructive`; the
  confirmation of a saved form and the refusal of an answer, rendered with the page, no longer have a live role.
- The development requirements take `phil/ux-kit-bundle` 0.10, the minor version released with it, and no earlier one.
- The game master's page has a budget of queries in the tests: thirteen, whatever the number of alerts. The
  development requirements take `phil/dev-tools` 0.9, which counts them.

### Security

- Requires `twig/twig` 3.32.1: the security release of Twig of 2026-12-21 fixes the advisories on the earlier versions,
  which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`, `CVE-2026-156285` and
  `CVE-2026-156286`.
- Requires `phil/content-warnings-bundle` 0.2.3-alpha, its latest security release; earlier versions are no longer
  accepted.

## 0.3.0-alpha - 2026-12-18

It requires the next minor version of `tilttek/table-safety`,
`tilttek_table_safety_signal` gains a column, and the stars and wishes need the application's `TableSessions`.

### Security

- An answer to a check-in sends the check-in its page showed, kept in the new column `check_in`, and counts for that
  one alone: an answer from a screen left open while the game master asked again is refused — the page says why, a
  script is answered 409 — and no longer counts for the new check-in. The tally no longer takes the answers raised
  after the check-in at the second, which counted those of the check-in before in the same second (audit T-57, T-87).
- The screens tell whether a check-in is open without reading its answers, and the game master's screen counts them in
  the database, through the new index on `check_in` and `kind`: answers piling up no longer weigh on every screen of
  the table (audit T-15, T-20).
- A participant gives one answer to a check-in, `cadence.answers`, counted for a day under the check-in and the
  participant, with `symfony/rate-limiter` installed; a further answer is refused, so that one person cannot tip the
  tally (audit T-15, T-20).
- The stars and wishes are kept only for a session the application's new `TableSessions` says the participant took
  part in, named in `table_sessions`; without it, every session is unknown and answers 404. The command
  `tilttek:table-safety:purge-feedback` deletes the stars and wishes older than `feedback_retention`, 180 days by
  default (audit T-26).
- Requires `phil/content-warnings-bundle` 0.2.2-alpha, its latest security release; earlier versions are no longer
  accepted.
- Requires `tilttek/table-safety` 0.5.0-alpha, its latest security release; earlier versions are no longer accepted.

### Added

- `TableSessions` and `NoTableSessions`; the options `table_sessions`, `cadence.answers` and `feedback_retention`; the
  command `tilttek:table-safety:purge-feedback`.

### Changed

- `/table-safety/{table}/feedback/{session}` answers 404 for a session the application's `TableSessions` does not
  confirm, and for every session without one.
- An answer to a check-in without the identifier of the table's last check-in, `check_in`, is refused.
- The development requirements take `phil/paged-media` 0.2, the minor version published on 2026-12-16, and no earlier
  one.
- The development requirements take `phil/ux-kit-bundle`, the new name of `phil/ux-kit`, which the suggestions name too.

### Fixed

- Raising a signal and marking one seen answer with `Vary: Accept`, since each chooses between a redirection and JSON
  by that header: a shared cache no longer serves one to a request that asked for the other. Their redirections are
  also private and never stored.

## 0.2.0-alpha - 2026-12-16

The topics of Mercure change name at each period, `tilttek_table_safety_feedback`
gains a column, and the bundle requires `tilttek/table-safety` 0.4.

### Security

- The topics of a table end with the number of their period, `mercure.subscription_lifetime` seconds long, 300 by
  default; a signal goes to those of the period it is pushed in, and the token of a subscription expires with its
  period. The Stimulus controller renews the subscription through `GET /table-safety/{table}/subscription`, which checks
  the viewer's role again: a game master who lost their role, or a participant no longer at the table, stops receiving
  its signals within one lifetime, whatever the hub does with a connection already open (audit T-14).
- The game master's screen lists the alerts not seen yet, oldest first, by pages of 50, however many signals followed
  them; and a participant who raises more signals than `cadence` allows, 10 in 60 seconds by default, is answered 429,
  with `symfony/rate-limiter` installed (audit T-38).
- `DbalSignalStore::recent()` leaves out the signals of the other audience in its query, before the limit: discreet
  signals no longer push the table's out of a participant's screen and feed (audit T-70, T-71).
- `DbalFeedbackStore` keeps the moment of each participant's first stars and wishes, `first_given_at`, so that the
  summary of a session keeps each participant's place when they change or take back their answers (audit T-40); its
  migration is in [Upgrading](doc/upgrading.md).
- Requires `symfony/form`, `symfony/http-foundation`, `symfony/http-kernel` and `symfony/routing` 8.2.2: the security
  releases of Symfony of 2026-12-16 fix the advisories on the earlier versions, which are no longer accepted. The
  advisories fixed: `symfony/form` `CVE-2026-151734` and `CVE-2026-149616`; `symfony/http-foundation` `CVE-2026-149603`
  (high), `CVE-2026-149628` (high), `CVE-2026-151726` (high), `CVE-2026-149601`, `CVE-2026-149602`, `CVE-2026-149622`,
  `CVE-2026-151222` and `CVE-2026-150267`; `symfony/http-kernel` `CVE-2026-149617` (high), `CVE-2026-149618`,
  `CVE-2026-149623`, `CVE-2026-149630`, `CVE-2026-149636`, `CVE-2026-149646`, `CVE-2026-150097` and `CVE-2026-151743`;
  `symfony/routing` `CVE-2026-149619`, `CVE-2026-149620` and `CVE-2026-149621`.
- Requires `phil/content-warnings-bundle` 0.2.1-alpha, its latest security release; earlier versions are no longer
  accepted.
- Requires `tilttek/table-safety` 0.4.0-alpha, its latest security release; earlier versions are no longer accepted.

### Added

- The route `tilttek_table_safety_subscription`, the options `mercure.subscription_lifetime` and `cadence`, and
  `symfony/rate-limiter` among the suggested packages.
- `SignalTopics::expiresAt()`, `SignalSubscriptions::renewIn()`, and the values `renew-url` and `renew-in` of the
  Stimulus controller.

### Changed

- `SignalTopics::topic()` and `SignalTopics::readBy()` take the moment of the period; `MercureSignalObserver` and
  `SignalSubscriptions` take a clock.
- `Views::live()` gives the URL of the renewal and how many seconds the subscription lasts.
- The development requirements take Symfony UX 3.9 (`symfony/ux-twig-component`), for its hardening of the requests
  the components answer.
- The development requirements accept `phil/privacy-bundle` 0.4, the minor version of its main branch and no earlier
  one, so that the package installs on its own beside that bundle.
- The development requirements take `phil/ux-kit` 0.9, the minor version published on 2026-12-11, and no earlier one.

## 0.1.2-alpha - 2026-11-25

### Changed

- The report of `TableSafetyPrivacy` names `tilttek_table_safety_signal` as redacted rather than pseudonymised: the
  erasure clears the author of a named signal and writes no pseudonym, and the signal stays until the purge, its table
  and moment possibly pointing to the participant. The reason of each choice is in [Privacy](doc/privacy.md).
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
  `twig/twig` 3.31, `symfony/ux-twig-component` 3.8, `symfony/translation-contracts` 3.8.

## 0.1.0-alpha - 2026-11-20

### Added

- The configuration: the store, the connection, the access, the layout, the defaults of a table, the Mercure hub, the
  retention of the signals, the threshold of the stars and wishes, the kit's subdirectory and the kind of a
  participant's reference.
- `TableAccess` and `NoTableAccess`: who takes part in a table and who runs it, from the application.
- The stores on Doctrine DBAL and the four tables, added to the schema the ORM generates by `TableSafetySchemaListener`;
  the participations keep the moment of the first answer, `first_answered_at`, whose migration `doc/upgrading.md`
  describes.
- The forms `ThemeAnswersType`, `SessionZeroType`, `StarsAndWishesType`, `SafetyToolsType` and `TableSettingsType`.
- The screens of the table, the answers, the session zero, the stars and wishes and the game master, built of the
  kit's recipes `Card`, `Badge`, `Button` and `Alert`, working without JavaScript, in English and French. What the
  table agreed is the protective list for the game master, from the first answer and without authors, and the summary
  in whole groups of the answers threshold for the players; the session zero sends a need of safety to the lines and
  veils and the consent checklist.
- The routes of the signals: raising, the feed and marking as seen.
- `MercureSignalObserver` and `SignalSubscriptions`: the signals pushed to the private topics of their table, with
  identifiers only; a hub that fails, by URL or built into the server, is logged.
- The Stimulus controller `tilttek--table-safety--signals`, which sends the signals in the background and announces
  each new one.
- The printable cards of a table — the X-card, the sheet of the lines and veils and that of the consent checklist —,
  blank, as a page without JavaScript and, with `phil/paged-media`, as a PDF by `SafetyCardsPdf`.
- The command `tilttek:table-safety:purge-signals`.
- `TableSafetyPrivacy`: a participant's export and erasure for `phil/privacy-bundle`.
- The Twig functions `table_safety_kit()` and `table_safety_tools()`.
- The Symfony Flex recipe, in `recipe/`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
