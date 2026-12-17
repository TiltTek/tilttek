# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/campaign-stats` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.0-alpha: `CampaignSummary::$dice` becomes nullable, and is null over a period.

### Added

- `DiceSummary::ofTable()` and `DiceSummary::TABLE_MIN_PLAYERS`: the table's dice, a kind of die left out when fewer
  than three players rolled it or one player rolled more than half of it.

### Security

- `CampaignStatistics::summary()` gave the table's dice over any period, and every kind of die, even one a single player
  rolled: a player could read another's luck from a die that player alone rolled, or from two periods that overlap but
  for one roll. The table's dice now come over the campaign's whole life alone, null over a period without the rolls
  being read, and a kind of die is shown only when three players or more rolled it and none more than half of it (audit
  T-86).

## 0.1.0-alpha - 2026-12-11

### Added

- `Session`, `SessionOutcome`, `Milestone`, `MilestoneKind`, `Roll` and `Period`: what a campaign records — sessions
  held with their length and players, or cancelled; levels, steps of the story and memorable moments; the dice rolled —
  bounded and checked.
- `Contract\CampaignSource`: the port the statistics read a campaign from, so nothing is stored twice;
  `Store\InMemoryCampaignSource` for the tests and the examples.
- `CampaignStatistics`, `CampaignSummary` and `Attendance`: the summary of a campaign computed when asked — sessions
  held and cancelled, a session reported twice counted once, minutes played and the average length, the first and last
  sessions, attendance by player, milestones in their order, the table's dice; at most 10 000 items read from each
  source, `truncated` when there were more; a fuzz target.
- `DiceSummary` and `DieTally`: rolls added up by kind of die, average beside a fair die's, highest and lowest faces;
  `luckOf()` shows a player their own luck and no one else.
- `Exception\CampaignStatsExceptionInterface`, `Exception\InvalidCampaignStats` and `Exception\PrivateLuck`.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
