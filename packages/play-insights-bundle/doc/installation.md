# Installation

```sh
composer require tilttek/play-insights-bundle
```

Then register the bundle in `config/bundles.php`, after `phil/reporting-bundle`, whose dashboards show its series:

```php
Phil\ReportingBundle\PhilReportingBundle::class => ['all' => true],
Tilttek\PlayInsightsBundle\TilttekPlayInsightsBundle::class => ['all' => true],
```

The package needs PHP 8.5 or later, Symfony 8.2 or later and Doctrine DBAL 4.6 or later.

## The table of the counts

The counts are kept in `tilttek_play_insights_tally`, through the Doctrine DBAL connection of the configuration. With
the ORM installed, the bundle adds the table to the schema the ORM generates for that connection:

```sh
bin/console doctrine:migrations:diff
bin/console doctrine:migrations:migrate
```

| Column | Holds |
|---|---|
| `kind` | `quest_step`, `badge`, `level` or `die`. |
| `day` | The day, written `Y-m-d` in the configured time zone. |
| `name` | The quest, the badge, the track or the type of die. |
| `part` | The step of a quest or the level of a track; empty otherwise. |
| `outcome` | `started`, `succeeded` or `failed` for a quest step; empty otherwise. |
| `total` | The count. |

The table has no column for a person, a session, a device or an address: the absence is the guarantee. Its primary
key, which starts with the kind and the day, serves the reads by period. Without the ORM, create the table from
`PlayInsightsTables::configure()` in a migration of your own.
