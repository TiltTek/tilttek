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

The table has no column for a person, a session, a device or an address: the absence is the guarantee. Its primary key,
which starts with the kind and the day, serves the reads by period. Without the ORM, create the table from
`PlayInsightsTables::configure($schema, $platform)` in a migration of your own.

## Upgrading from 0.1

Until 0.2, the tables that `doctrine:migrations:diff` created on MySQL and MariaDB took the default collation of the
server, `utf8mb4_0900_ai_ci` on MySQL 8, which ignores case and accents. The identifiers and the codes now take
`utf8mb4_bin`: `doctrine:migrations:diff` writes the migration, `doctrine:migrations:migrate` runs it, and every row is
kept. It was tried on MySQL 8.4 and MariaDB 11.8. MySQL rewrites the tables and holds the writes meanwhile: choose a
quiet moment for large ones. On PostgreSQL and SQLite, which already compare the bytes, there is nothing to run.

Without the ORM, bring each table to its new columns in a migration of the application:

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\PlayInsightsBundle\Infrastructure\Doctrine\PlayInsightsTables;

$manager = $connection->createSchemaManager();
$tables = PlayInsightsTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**What the collation had already confused stays confused.** Two quests, badges, tracks or steps whose codes differ by
case only shared one count, kept under the code counted first that day: nothing tells the two apart afterwards. From the
migration on, each has its own. No member is concerned: the table names none.
