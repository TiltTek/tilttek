# Database

## `tilttek_advent_calendar_opening`

The openings, through Doctrine DBAL. The table is added to the schema the ORM generates for the configured connection by
`OpeningsSchemaListener`, so that `doctrine:migrations:diff` writes its migration and `doctrine:schema:validate` does
not ask to drop it. Without the ORM, create it from `AdventCalendarTables::configure($schema, $platform)`.

| Column | Type | Holds |
|---|---|---|
| `calendar` | `string(64)` | The calendar's identifier. |
| `member` | `string(320)` | The member's reference, `member:44`. |
| `day` | `smallint` | The box. |
| `opened_at` | `datetime_immutable` | When it was first opened, in UTC, to the second. |
| `delivered` | `boolean`, false by default | Whether its `BoxOpened` was dispatched without an exception. |
| `surprise` | `json`, nullable | The surprise the box held when it was opened; null for a row older than the column. |

The primary key `(calendar, member, day)` is the guard that makes an opening happen once: two requests that open the
same box at once both insert, one wins, and the other is told the box was opened already. The insert runs in a
transaction of its own, nested in the caller's, so that the refused insert never spoils a transaction
PostgreSQL would otherwise abort. The index `tilttek_advent_calendar_opening_member` serves a member's export and
erasure.

An opening is inserted with `delivered` false. Once its `BoxOpened` was dispatched without an exception, one
conditional update turns it true; a listener that failed leaves it false, and the next opening of the calendar by the
member, or `AdventCalendar::deliver()`, dispatches it again. Listeners of `BoxOpened` are therefore idempotent.

## `tilttek_advent_calendar`

The calendars the site edits, mapped by the ORM to `CalendarRecord`: `id`, `title`, `timezone`, `first_date`,
`closing_date`, `policy`, `catch_up_days`, `published`, and `surprises` as JSON, one per box in the order of the days.
The table exists only with the ORM.

## Upgrading from 0.2

Until 0.3, the tables that `doctrine:migrations:diff` created on MySQL and MariaDB took the default collation of the
server, `utf8mb4_0900_ai_ci` on MySQL 8, which ignores case and accents. The identifiers and the codes now take
`utf8mb4_bin`: `doctrine:migrations:diff` writes the migration, `doctrine:migrations:migrate` runs it, and every row is
kept. It was tried on MySQL 8.4 and MariaDB 11.8. MySQL rewrites the tables and holds the writes meanwhile: choose a
quiet moment for large ones. On PostgreSQL and SQLite, which already compare the bytes, there is nothing to run.

Without the ORM, bring each table to its new columns in a migration of the application:

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\AdventCalendarBundle\Infrastructure\Doctrine\AdventCalendarTables;

$manager = $connection->createSchemaManager();
$tables = AdventCalendarTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**`utf8mb4_bin` ignores the spaces that end a text.** The bundle compares the lengths too: of two members whose
identifiers differ by these spaces only, neither reads, replaces nor erases what is the other's. A table keeps one of
the two under a key: writing the second throws `InvalidCalendar`, and the row of the first stays as it is. If a table
holds both under one key, the migration stops on `Duplicate entry` without losing a row; rename or delete the one with
the spaces, then run it again. This query finds them; ask it of each table and column that names a member:

```sql
SELECT member FROM tilttek_advent_calendar_opening WHERE member LIKE '% ';
```

**What the collation had already confused stays to be repaired.** Only members whose identifiers differ by case or
accents are concerned, never numbers or UUIDs written one way. This query lists them, `app_user` and `id` being the
table and the column of the application's accounts; on MariaDB, name the default collation of the server instead:

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

A box opened by one was open for the other, who could not open it and received nothing. After the migration, each
opening belongs to the member who made it: the other can open the boxes their calendar's policy still allows. Give them
the surprises of the boxes that are closed.
