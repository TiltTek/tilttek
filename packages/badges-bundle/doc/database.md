# The badges in the database

| Table | One row per | Columns |
|---|---|---|
| `tilttek_badges_contribution` | badge, path and activity | `badge`, `path`, `activity`, `member`, `quantity`, `occurred_at` |
| `tilttek_badges_award` | member, badge and number | `badge`, `member`, `number`, `awarded_at`, `cause`, `manual`, `notice` |
| `tilttek_badges_profile` | member who shows a badge | `member`, `shown` (JSON), `featured` (JSON), `title` |
| `tilttek_badges_grant` | member and application | `member`, `client`, `granted_at` |

A contribution, an award or a consent is inserted by a statement that writes nothing when its row is already there,
without aborting the surrounding transaction: `ON CONFLICT DO NOTHING` on PostgreSQL, `INSERT IGNORE` on MySQL and
MariaDB, `INSERT OR IGNORE` on SQLite. On another platform, a plain insertion lets the unique violation of a race reach
the caller. A cancellation reads and deletes the activity's contributions in one transaction. Dates are written in UTC,
to the second.

A change of what a member shows locks the row of their profile until it is written: two gestures at the same moment
follow each other. On another platform than these four, the change is refused, rather than written without a lock. Since
11.6, MariaDB ends a transaction of the application that read the profile before another gesture changed it: run that
transaction again.

Members are written as their references, `member:44`, up to 320 bytes.

The `notice` column of an award holds the notice the projection still owes its observer: `awarded` until the event of
an award earned by the activity has been dispatched, `revoked` for a withdrawn award until the event of its withdrawal
has been dispatched — the row is deleted then —, nothing otherwise. A withdrawn award is no longer held. An existing
`tilttek_badges_award` table gains the column through the application's next migration.

## Upgrading from 0.4

`tilttek_badges_contribution` gains the column `mark`, 64 characters or null, which the `distinct` criterion counts.
`doctrine:migrations:diff` writes the migration, and no row is lost; without the ORM, the loop
[below](#upgrading-from-03) adds it. Run it before the new code serves a request. The contributions already kept have no
mark: when a badge takes a `distinct` criterion, rebuild its projection with `tilttek:activity:rebuild`, or a revocable
badge would be withdrawn at the member's next activity.

## Upgrading from 0.3

Until 0.4, the tables that `doctrine:migrations:diff` created on MySQL and MariaDB took the default collation of the
server, `utf8mb4_0900_ai_ci` on MySQL 8, which ignores case and accents. The identifiers and the codes now take
`utf8mb4_bin`: `doctrine:migrations:diff` writes the migration, `doctrine:migrations:migrate` runs it, and every row is
kept. It was tried on MySQL 8.4 and MariaDB 11.8. MySQL rewrites the tables and holds the writes meanwhile: choose a
quiet moment for large ones. On PostgreSQL and SQLite, which already compare the bytes, there is nothing to run.

Without the ORM, bring each table to its new columns in a migration of the application:

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\BadgesTables;

$manager = $connection->createSchemaManager();
$tables = BadgesTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**`utf8mb4_bin` ignores the spaces that end a text.** The bundle compares the lengths too: of two members whose
identifiers differ by these spaces only, neither reads, replaces nor erases what is the other's. A table keeps one of
the two under a key: writing the second throws `IdentifierTaken`, and the row of the first stays as it is.

A projection does not stop on this refusal: it logs the identifier as an error, skips the award and goes on for the
others. Correct one of the two identifiers in your application and in the activity kept, then rebuild the projection. A
rebuild without a correction gives the same result. Any other error still stops the projection.

If a table holds both under one key, the migration stops on `Duplicate entry` without losing a row; rename or delete the
one with the spaces, then run it again. This query finds them; ask it of each table and column that names a member:

```sql
SELECT member FROM tilttek_badges_award WHERE member LIKE '% ';
```

**What the collation had already confused stays to be repaired.** Only members whose identifiers differ by case or
accents are concerned, never numbers or UUIDs written one way. This query lists them, `app_user` and `id` being the
table and the column of the application's accounts; on MariaDB, name the default collation of the server instead:

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

A badge awarded to one of them was not written for the other, who seemed to hold it; the profile of the last one who
saved it replaced the other's; and an application that one allowed to read their badges could read those of the other.
After the migration, each award, profile and consent belongs to the identifier its row holds. `tilttek:activity:rebuild
badges` awards again what the activity earned; ask both to look at their profile and at the applications they allow.
