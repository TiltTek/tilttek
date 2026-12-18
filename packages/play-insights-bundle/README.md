# tilttek/play-insights-bundle

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/play-insights-bundle/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/play-insights-bundle)

**Play analytics in aggregate: quest steps started, succeeded and failed, badges unlocked by day, drop-off by level and
dice rolled by type, charted by phil/reporting-bundle, with no player or session identifier.**

tilttek/play-insights-bundle counts what happens in play — a quest step started, a badge unlocked, a level reached,
dice rolled — and keeps nothing but the count: one row per day, per quest step and outcome, per badge, per level of a
track and per type of die. Who played, in which session or from which device is never written, and a name shaped like
an identifier (a UUID, a ULID, a long number, an address) is refused, so a count cannot be turned back into the trail
of one player.

The counts come from the observers of `tilttek/quests`, `tilttek/progression` and `tilttek/badges`, or from the
application, which tells what happened, never to whom. They are read over a period as four series of
`phil/reporting-bundle`, ready for its dashboards: completion by quest step, badges unlocked by day, drop-off by level
— how many reached each level and how many went no further — and dice rolled by type. The counts are kept by Doctrine
DBAL in one table the application's migrations create, or in memory for tests.

`tilttek/gamification-insights` watches the economy — where points come from and where they go —; this bundle watches
the course of play. Both report through `phil/reporting-bundle`.

## Status

| Part | State |
|---|---|
| `TilttekPlayInsightsBundle` and its configuration `tilttek_play_insights` | Implemented and tested |
| `PlayRecorder`: steps, badges, levels and dice counted by day, in the configured time zone | Implemented and tested |
| `PlayTallies`: the observer of quests, progression and badges, which drops who played | Implemented and tested |
| `TallyKey`: codes only, identifiers refused | Implemented and tested |
| `PlayInsights`: completion by step, badges by day, drop-off by level, dice by type, over a period | Implemented and tested |
| The four series of `phil/reporting-bundle` | Implemented and tested |
| `DbalTallyStore` and its table, added to the schema of the ORM; `InMemoryTallyStore` | Implemented and tested |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements, installing and the table of the counts. |
| [Configuration](doc/configuration.md) | Every option, with an example. |
| [Recording play](doc/recording.md) | What is counted, from the observers or the application, and what never is. |
| [Reports](doc/reports.md) | The aggregates, their four series and how they are read. |
| [Extension points](doc/extension-points.md) | The services to replace, and when they are stable. |
| [Testing](doc/testing.md) | The bundle's tests. |
| [Reference](doc/reference.md) | Every class and service of the bundle. |

## Quick start

```php
// config/bundles.php
Phil\ReportingBundle\PhilReportingBundle::class => ['all' => true],
Tilttek\PlayInsightsBundle\TilttekPlayInsightsBundle::class => ['all' => true],
```

```yaml
# config/packages/tilttek_play_insights.yaml
tilttek_play_insights:
    time_zone: America/Toronto
```

```php
use Tilttek\PlayInsightsBundle\Application\PlayRecorder;

$recorder->stepStarted('dragon-hunt', 'find-the-lair');
$recorder->stepFailed('dragon-hunt', 'find-the-lair');
$recorder->diceRolled('d6', 3);
```

```yaml
# config/packages/phil_reporting.yaml: a dashboard of the play
phil_reporting:
    dashboards:
        play:
            title: Play
            widgets:
                - { series: tilttek_play_insights.quest_steps, title: Quest steps }
                - { series: tilttek_play_insights.level_drop_off, render: table }
```

## Requirements

PHP 8.5 or later, Symfony 8.2 or later and Doctrine DBAL 4.6 or later.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
