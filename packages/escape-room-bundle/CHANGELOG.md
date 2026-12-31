# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/escape-room-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.7.0-alpha.

### Added

- `GameDesk::withoutPuzzles()`: a game read without its puzzles when the catalog changed since, and
  `GameRecord::$deadline`. See [Upgrading](doc/upgrading.md#a-game-store-of-your-own) for a `GameStore` of your own.

### Fixed

- A team takes its result off the public leaderboard even when the room, a puzzle or a hint of its game left the
  catalog: `GameDesk::consent($id, false)` failed to read the game, its page answered 404, and the result stayed public.
  The page of such a game now says where the result stands, with the button that takes it off.
- The documentation installs the recipes of the kit one at a time, and says that `symfony/http-client` is needed: its
  command named several at once, which `ux:install` refuses.

## 0.6.0-alpha - 2026-12-29

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings the identifiers to `utf8mb4_bin` and keeps every row. It stops if a table holds two identifiers that differ by
final spaces only. See [Upgrading](doc/upgrading.md#the-collation-of-the-identifiers). On PostgreSQL, there is nothing
to run.

### Security

- On MySQL and MariaDB, the games, results and bookings of the team `ann` are no longer read, exported or erased as
  those of `Ann` or `ánn`, and the seats of two sessions whose identifiers differ by case are no longer counted
  together: the tables took the default collation of the server, which ignores case and accents.
  `EscapeRoomTables::configure()` takes the platform of the connection, which the schema listener gives.
- On MySQL and MariaDB, the games and the bookings of a team or a session are no longer taken for those of an identifier
  that differs by final spaces only, which these databases ignore: the lengths are compared too.

### Changed

- The development requirements accept `phil/privacy-bundle` 0.7, the minor version its main branch opens, as well as
  0.6.

## 0.5.1-alpha - 2026-12-22

### Changed

- The console follows the new `Button` and `Alert` of `phil/ux-kit-bundle`: the button that ends the game and the
  refusal of a move are in `danger`, which replaces `destructive`; the refusal, rendered with the page, no longer has a
  live role.
- The leaderboard has a budget of queries in the tests: one, whatever the number of teams. The development
  requirements take `phil/dev-tools` 0.9, which counts them.

### Fixed

- The deadline of a game is right around a change of time, when the clock runs in a timezone that has one: it was an
  hour off.

### Security

- Requires `twig/twig` 3.32.1: the security release of Twig of 2026-12-21 fixes the advisories on the earlier versions,
  which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`, `CVE-2026-156285` and
  `CVE-2026-156286`.

## 0.5.0-alpha - 2026-12-18

Requires the next minor version of `tilttek/escape-room`, which brings the options of a puzzle and the time to set a
room again.

### Added

- The options `reset` and `choices` of a room: the seconds the staff needs to set it again, and the options shown for
  each multiple-choice puzzle, by puzzle identifier.
- `GameDesk::choose()`, which plays the option a team picked and keeps the options shown and the pick in the game's
  journal, and `GameDesk::readyAt()`, when the room is ready for the next team.

### Changed

- The development requirements take `phil/ux-kit-bundle`, the new name of `phil/ux-kit`, which the suggestions name too.
- Accepts `tilttek/escape-room` 0.2, the minor version its main branch opens, as well as 0.1.1.
- Accepts `tilttek/puzzle-builder` 0.2, the minor version its main branch opens, as well as 0.1.1.

### Fixed

- The console's actions and the team's consent answer with `Vary: Accept`, since each chooses between a redirection
  and JSON by that header: a shared cache no longer serves one to a request that asked for the other.

## 0.4.0-alpha - 2026-12-16

`GameStore` and `ResultStore` change, `tilttek_escape_room_game` gains a column, and
the Mercure topics change name at each period; see [Upgrading](doc/upgrading.md).

### Security

- A move writes the game back only at the revision it read it: `GameStore::update()` lands by one statement
  conditioned on the revision, and a move that lost the race is refused with `DeskRefused::moved()` instead of writing
  over the game a state read before. The end of a game, or a consent, read before a withdrawal no longer publishes the
  result again (audit T-16), two consents no longer leave the result public while the game is private (audit T-22), and
  a consent read before an erasure no longer brings the game and its result back (audit T-54).
- A result is a copy of its game at one revision, the consent included: `ResultStore::record()` writes it, in a
  transaction that locks the row of the game, only while the game is at that revision, so that the leaderboard reads
  the consent the last move wrote (audit T-16, T-22, T-54).
- `expire()`, whose claim cannot be made twice, plays the end again on the game as written when another move wrote it
  after the claim, three times at most.
- Games kept in Doctrine count their guesses in a store every worker reads: without `symfony/rate-limiter`, the
  container is not built unless `guess_limiter` names a limiter; the counts in memory remain for the games in memory
  (audit T-66).
- The leaderboard is answered `no-store`, instead of public for a minute: a result whose team withdrew its consent
  leaves it at the next reading (audit T-69).
- The topic of a game ends with the number of its period, `mercure.subscription_lifetime` seconds long, 300 by default;
  a move goes to the topic of the period it is played in, and the token of a subscription expires with its period. The
  Stimulus controllers renew the subscription through `GET /escape-room/screen/{game}/subscription`, which asks
  `EscapeRoomAccess` again: a viewer who lost the right to watch stops hearing of the moves within one lifetime,
  whatever the hub does with a connection already open (audit T-81).
- The version of the hint screen is drawn from what it shows alone, its countdown aside: a viewer can no longer tell
  from it when the team guesses. The console keeps a version of the whole state (audit T-84).
- Requires `symfony/http-foundation`, `symfony/http-kernel` and `symfony/routing` 8.2.2: the security releases of
  Symfony of 2026-12-16 fix the advisories on the earlier versions, which are no longer accepted. The advisories fixed:
  `symfony/http-foundation` `CVE-2026-149603` (high), `CVE-2026-149628` (high), `CVE-2026-151726` (high),
  `CVE-2026-149601`, `CVE-2026-149602`, `CVE-2026-149622`, `CVE-2026-151222` and `CVE-2026-150267`;
  `symfony/http-kernel` `CVE-2026-149617` (high), `CVE-2026-149618`, `CVE-2026-149623`, `CVE-2026-149630`,
  `CVE-2026-149636`, `CVE-2026-149646`, `CVE-2026-150097` and `CVE-2026-151743`; `symfony/routing` `CVE-2026-149619`,
  `CVE-2026-149620` and `CVE-2026-149621`.

### Added

- `GameStore::create()`, `GameStore::update()`, `Contract\GameRecord`, `StoredGame::$revision` and
  `DeskRefused::moved()`.
- The route `tilttek_escape_room_screen_subscription`, the option `mercure.subscription_lifetime`,
  `EscapeRoomTopics::expiresAt()`, `ScreenSubscriptions::renewIn()`, `Views::console()`, and the values `renew-url` and
  `renew-in` of the Stimulus controllers.
- The column `revision` of `tilttek_escape_room_game`.

### Changed

- `GameStore::find()` returns a `GameRecord`; `GameStore::eraseTeam()` moves the revision of the games it changes on.
- `ResultStore::record()` takes the revision of the game; `InMemoryResultStore` takes the store of the games.
- `EscapeRoomTopics::topic()` takes the moment; `MercureScreenPublisher` and `ScreenSubscriptions` take a clock.
- `ConsentController` answers 409 to a choice sent while another move wrote the game.
- The development requirements take `phil/privacy-bundle` 0.6, the minor version published on 2026-12-11, and no earlier
  one.

### Removed

- `GameStore::save()` and `ResultStore::consent()`: a consent writes the result again with the game.

## 0.3.0-alpha - 2026-12-11

### Security

- Requires Symfony UX 3.9 (`symfony/ux-twig-component`), for its hardening of the requests the components answer;
  earlier versions are no longer accepted.

### Added

- `GameStore::claimExpiry()` takes the deadline away from a game whose countdown still runs, by a conditional write,
  and says whether it did. An implementation of the application's own adds it.

### Changed

- `GameDesk::expire()` claims the game's deadline before it ends the game: when two runs end the same game at once —
  two workers without a shared lock, the command beside the schedule —, only the one whose claim lands dispatches
  `GameFinished` and tells the screens `finish`.

## 0.2.2-alpha - 2026-12-02

### Changed

- The schedule `tilttek_escape_room` is stateful by default: the bundle prepends `stateful: true` and
  `process_only_last_missed_run: true` to `scheduler.schedules.tilttek_escape_room` of Symfony 8.2, so that a worker
  that restarts resumes where the last one stopped, sends the runs missed meanwhile as one, and runs under the lock
  `scheduler_tilttek_escape_room` of `lock.factory` when that service exists. The application's own
  `scheduler.schedules.tilttek_escape_room` passes over these options; the doc says how to share the pool and the lock
  between hosts.

## 0.2.1-alpha - 2026-12-01

### Changed

- The development requirements accept `phil/privacy-bundle` 0.4, the minor version of its main branch and no earlier
  one, so that the package installs on its own beside that bundle.

### Security

- Requires `tilttek/escape-room` 0.1.1-alpha, which no longer accepts the vulnerable versions of its own dependencies;
  earlier versions are no longer accepted.
- Requires `tilttek/puzzle-builder` 0.1.1-alpha, whose `Progress::fromArray()` refuses moves that could not have been
  played; earlier versions are no longer accepted.

## 0.2.0-alpha - 2026-11-25

The erasure of a member deletes what no longer serves and pseudonymises only what a running game or a booking needs; the
reason of each choice is in [Privacy](doc/privacy.md#erasure). A `GameStore` or `ScreenStore` of your own implements
`forget()`, and a `ResultStore` of your own implements `forgetTeam()` in place of `eraseTeam()`.

### Added

- `GameStore::forget()` and `ScreenStore::forget()`, which delete the games and the screens named, on Doctrine DBAL
  by pages of 500 identifiers and in memory.
- `ResultStore::forgetTeam()`, which deletes the results of a team.

### Changed

- `EscapeRoomPrivacy::erase()` deletes the games of the member that are over, their screens, and every result of the
  member; a game still running keeps running under the pseudonym, with the consent to show its result withdrawn; a
  screen the member showed as a host is deleted once its game is over or gone, and keeps the pseudonym while it runs;
  the bookings stay under the pseudonym. The report names `tilttek_escape_room_screen.game` too, and each column as
  `deleted`, or `pseudonymised` while a game runs and for the bookings.
- `GameStore::eraseTeam()` withdraws the consent to show the result of each game it rewrites.

- The development requirements accept `phil/privacy-bundle` 0.3, the version published on 2026-11-24, and no earlier
  one, so that the package installs on its own beside the published version of that bundle.

### Removed

- `ResultStore::eraseTeam()`: a withdrawn result serves nothing, and `forgetTeam()` deletes it.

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

- `TilttekEscapeRoomBundle` and the configuration `tilttek_escape_room`: the store, the connection, the rooms or the
  application's catalog, the access, the names of the teams, the reservations and the rules of the rooms, the limit of
  the guesses, the schedule, Mercure, the layout, the size of the leaderboard, the kit, the celebration, the translation
  domain and the kind of a member.
- `Application\GameDesk`: a game started under an identifier the application chooses; each move read from the store,
  played, written back with the moment its countdown reaches zero, and told to the screens; the result of an escape
  recorded; the hint screen kept; expiries once each, the earliest first, by batches of 1 to 1 000; the consent; the
  public leaderboard.
- `Application\Contract\RoomCatalog`, `EscapeRoomAccess`, `TeamNames`, `GameStore`, `ResultStore`, `ScreenStore`,
  `PartyBookings` and `ScreenPublisher`, with `ConfiguredRoomCatalog`, `NoEscapeRoomAccess` and `UnnamedTeams`;
  `Application\Screen`, `ScreenKind`, `StoredGame`, `EscapeRoomTopics` and `Exception\DeskRefused`.
- `EscapeRoomTables` and `EscapeRoomSchemaListener`: the five tables of the games, the results, the screens, the
  bookings and the locks of the sessions, added to the schema the ORM generates; `DbalGameStore`, `DbalResultStore`,
  `DbalScreenStore` and `DbalSeatLedger`, a booking decided and written under the lock of its session.
- `InMemoryGameStore`, `InMemoryResultStore`, `InMemoryScreenStore` and `InMemorySeatLedger`, tagged `kernel.reset`.
- The reservations of the sessions on `phil/reservation`, wired when it is installed, in the database or in memory; the
  application's own otherwise.
- `EscapeRoomSchedule`, `ExpireDue` and `ExpireDueHandler` for Symfony Scheduler; the command
  `tilttek:escape-room:expire`.
- `MercureScreenPublisher`, `ScreenSubscriptions` and `MercureHubPass`: each move told by a private update that names
  the move only, the hub named or detected, the authorization cookie of the game's topic.
- The routes of the console, the hint screen and its state, the consent and the leaderboard; `ConsoleController`,
  `ScreenController`, `ConsentController` and `LeaderboardController`, with `Screens` and `Views`.
- The templates of the console, the hint screen, its state and the leaderboard, built of the PHIL UX kit's recipes
  `Card`, `Badge`, `Button`, `Alert` and `Celebration`; the Twig functions `tilttek_escape_room_kit`,
  `tilttek_escape_room_domain` and `tilttek_escape_room_clock`; the texts in English and French.
- The Stimulus controllers `screen` and `console` of `@tilttek/escape-room`, with the DOM events
  `tilttek-escape-room:moved` and `tilttek-escape-room:finished`.
- `EscapeRoomPrivacy` for `phil/privacy-bundle`: a member's games, results, screens and bookings exported, and
  pseudonymised under one `erased:` reference of the erasure, their results withdrawn from the leaderboard.
- A Flex recipe in `recipe/0.1`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
