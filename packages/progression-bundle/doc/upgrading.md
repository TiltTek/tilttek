# Upgrading

## From 0.6 to 0.7

Until 0.7, the tables that `doctrine:migrations:diff` created on MySQL and MariaDB took the default collation of the
server, `utf8mb4_0900_ai_ci` on MySQL 8, which ignores case and accents. The identifiers and the codes now take
`utf8mb4_bin`: `doctrine:migrations:diff` writes the migration, `doctrine:migrations:migrate` runs it, and every row is
kept. It was tried on MySQL 8.4 and MariaDB 11.8. MySQL rewrites the tables and holds the writes meanwhile: choose a
quiet moment for large ones. On PostgreSQL and SQLite, which already compare the bytes, there is nothing to run.

Without the ORM, bring each table to its new columns in a migration of the application:

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\ProgressionTables;

$manager = $connection->createSchemaManager();
$tables = ProgressionTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**`utf8mb4_bin` ignores the spaces that end a text.** The bundle compares the lengths too: of two members whose
identifiers differ by these spaces only, neither reads, replaces nor erases what is the other's. A table keeps one of
the two under a key: writing the second throws `IdentifierTaken`, and the row of the first stays as it is.

A projection does not stop on this refusal: it logs the identifier as an error, skips the milestone or the streak and
goes on for the others. Correct one of the two identifiers in your application and in the activity kept, then rebuild
the projection. A rebuild without a correction gives the same result. Any other error still stops the projection.

If a table holds both under one key, the migration stops on `Duplicate entry` without losing a row; rename or delete the
one with the spaces, then run it again. This query finds them; ask it of each table and column that names a member:

```sql
SELECT member FROM tilttek_progression_streak_state WHERE member LIKE '% ';
```

**What the collation had already confused stays to be repaired.** Only members whose identifiers differ by case or
accents are concerned, never numbers or UUIDs written one way. This query lists them, `app_user` and `id` being the
table and the column of the application's accounts; on MariaDB, name the default collation of the server instead:

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Their experience was added together, a milestone reached by one was not written for the other, and the streaks, the
pauses and the reminder of the last one replaced the other's. After the migration, each row belongs to the identifier it
holds: `tilttek:activity:rebuild progression` computes again what the activity brought, and the one who lost a pause or
a reminder sets it again.

## From 0.5 to 0.6

`tilttek/progression` 0.6 is required. Its `StreakStore` gains `markReminded()`: an application that aliases a
[store of its own](extension-points.md) adds the method, as the
[upgrade notes of the library](https://github.com/tilttek/progression/blob/main/doc/upgrading.md) describe. The tables do
not change, and an application on the bundle's own stores changes nothing.

A reminder that came back after a member turned it off or was erased, before 0.6, is still in
`tilttek_progression_streak_reminder`. Nothing in the table tells it from one the member wants: remove the rows of the
members erased, which the application knows, and let the others turn theirs off again.
