# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/looking-for-group-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.1-alpha.

### Security

- Requires `phil/matchmaking-bundle` 0.2.1-alpha, its latest security release; earlier versions are no longer
  accepted.

## 0.2.0-alpha - 2026-12-29

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings `template` to `utf8mb4_bin` and keeps every row. See [Upgrading from
0.1](doc/configuration.md#upgrading-from-01). On PostgreSQL, there is nothing to run.

### Security

- On MySQL and MariaDB, the `template` of a post takes the `utf8mb4_bin` collation of the other keys: two templates
  whose keys differ by case are two in the database as they are in PHP.

## 0.1.0-alpha - 2026-12-26

### Added

- `TilttekLookingForGroupBundle` and its configuration `tilttek_looking_for_group`: the store, "doctrine" (the
  default), "service" or "memory", its connection and table prefix, the `safety_tool_policy` and the
  `message_retention_days`.
- `Application\LookingForGroup`: finding players, or a table, as matchmaking of
  `phil/matchmaking-bundle`; `post()`, `postFromTemplate()` and `edit()` keep a listing's criteria and its details
  together and refuse a system the application does not know; `search()` by kind, system, language, place, seats,
  beginners, safety tools, format and template, then by the minutes of the week shared, reading the details of every
  post found at once; `onboard()` and `requestTable()`; `otherTablesOf()`; `campaigns()`, `apply()` and
  `applicationMessage()`; `suggestsSafetyTool()`.
- `LookingForGroup::withdraw()`, which takes a response back with its message, and `forget()`, which deletes the details
  of a post and the messages of its applications.
- `Domain\TableMatches`, what every search returns: the posts found, and `$partial` when an older post that fits may be
  missing.
- `Application\PostRecords`: whose the details and the messages are, and when they go. A message is deleted when its
  application is declined, lapses or ends; the command `tilttek:looking-for-group:purge` deletes the messages past their
  retention and the details of the posts whose listing is gone.
- The export and the erasure of what a member wrote, through `phil/privacy-bundle` when it is installed.
- `Domain\Contract\UnitOfWork`: with the "doctrine" store, a listing and its details, or a response and its message,
  are written in one transaction. The message is written before the response, so that no introduction is announced
  without it; a response identifier taken by another application is refused, two at the same instant included.
- `Domain\TableSearch`, `Domain\TableMatch` and `Domain\OnboardingAnswers`.
- The "doctrine" store: `Infrastructure\Doctrine\DbalTableDetails` and `Infrastructure\Doctrine\DbalApplicationMessages`
  in tables of `Infrastructure\Doctrine\LookingForGroupTables` under `table_prefix` (`tilttek_lfg_` by default),
  keys in `utf8mb4_bin` on MySQL; `Infrastructure\Doctrine\LookingForGroupSchemaListener` for the migrations;
  `Domain\Exception\StoredRowUnreadable` for a row the bundle did not write; `Infrastructure\Doctrine\DbalRecordLedger`,
  who wrote each of them and when, in a third table.
- A fuzz target on what a search form hands the bundle, and benchmarks of a search among 1 000 posts and of a purge
  of 10 000 messages.
- The Flex recipe, and the documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`, each with its French twin beside it.
