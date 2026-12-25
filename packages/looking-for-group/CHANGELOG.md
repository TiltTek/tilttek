# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/looking-for-group` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.0-alpha.

### Added

- `PostKind`, `Seats` and `TableDetails`: a table looking for players or players looking for a table, 1 to 20 seats, a
  group meeting only the tables it fits at; systems of `tilttek/rpg-systems`, BCP 47 languages, safety tools of
  `tilttek/table-safety`, each kept once; `TableDetails::criteria()` under the criteria `lfg.*` of `phil/listings`, a
  regional language under its base language too.
- `SafetyToolPolicy` and `Exception\SafetyToolRequired`: a table names a safety tool as the site chooses, optional,
  recommended (the default) or required.
- `TableTemplate`, with `TableTemplate::introductory()`: a table posted again from a template, under the criterion
  `lfg.template`.
- `GameFormat` and `ApplicationMessage`: one-shots and campaigns under the criterion `lfg.format`, and the message of
  an application, 1 to 1 000 characters.
- `Discord\ForumAnnouncement` and `Discord\ForumTags`: a post as the body of a Discord execute-webhook request for a
  forum channel, its tags at most five, its area only, escaped so that it never becomes a link, no mention.
- `WeeklySlot` and `Availability`: the slots of a week in a time zone, compared in UTC on the offsets of the week asked,
  wrapped around the week, a minute covered twice counted once.
- `Contract\TableDetailsStore`, with `getMany()` to read the details of several posts at once, `Contract\ApplicationMessages`,
  and their stores in memory, `Memory\InMemoryTableDetails` and `Memory\InMemoryApplicationMessages`, each with
  `reset()`. Both contracts `delete()` what they keep, when a listing goes or a member asks to be erased.
- `Exception\LookingForGroupExceptionInterface`, `Exception\InvalidPost` and `Exception\UnknownSystem`.
- A fuzz target on what leaves for Discord.
- The package skeleton: `composer.json`, which requires `ext-mbstring` and no bundle, `phil-dev.php` and
  `composer-dependency-analyser.php`. Posting and searching through `phil/matchmaking-bundle` are in
  `tilttek/looking-for-group-bundle`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
