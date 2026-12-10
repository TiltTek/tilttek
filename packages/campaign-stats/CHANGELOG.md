# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/campaign-stats` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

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
