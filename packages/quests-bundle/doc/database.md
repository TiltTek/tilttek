# Database

The bundle adds six tables to the schema of its connection:

| Table | Primary key | Holds |
|---|---|---|
| `tilttek_quests_contribution` | quest, step, activity | What each activity brought to a step: member, value, moment |
| `tilttek_quests_enrolment` | quest, member | A member's acceptance — under a team — and abandonment |
| `tilttek_quests_completion` | quest, occurrence, subject | The journal of accomplished quests |
| `tilttek_quests_duel` | duel_key | The duels: sides, status, acceptance, end, winner |
| `tilttek_quests_invitation` | quest, member | The invitations to a team quest that starts together: team, leader, answer |
| `tilttek_quests_definition` | code | The quests' definitions as JSON, for `catalog: doctrine` |

Members, teams and subjects are written as `kind:identifier`, up to 320 bytes; dates in UTC, to the second.

**A contribution and a completion are written once.** Their primary key decides: the insertion writes nothing when the
row is there — `ON CONFLICT DO NOTHING` on PostgreSQL, `INSERT IGNORE` on MySQL and MariaDB, `INSERT OR IGNORE` on
SQLite; on another platform, a plain insertion whose unique violation reaches the caller. An enrolment, a duel, an
invitation and a definition are replaced in one transaction.

**A duel changes status once.** An answer, an expiry or a win is an `UPDATE … WHERE duel_key = ? AND status = ?` that
names the status the duel was read in: of two answers to the same offer, the second changes no row, and its request
reads the duel again.

## A catalog in the database

With `catalog: doctrine`, the `WritableCatalog` service is `DbalCatalog`:

```php
$catalog->save('winter-reading', ['admission' => 'accept', 'steps' => [['verbs' => ['book.read'], 'total' => 300]]]);
$catalog->remove('winter-reading');
```

A definition is read before it is saved, and the chains of the whole catalog are checked: a quest following one that
does not exist, or a removal that would leave a quest following nothing, is refused. Every question reads the table
again, so a quest saved is seen at once; removing a quest leaves its completions in the journal. After changing a quest
already under way, rebuild the projection.

## Upgrading from 0.5

`tilttek_quests_contribution` gains the column `mark`, 64 characters or null, which a step that counts different values
reads. `doctrine:migrations:diff` writes the migration, and no row is lost; without the ORM, the loop
[below](#upgrading-from-04) adds it. Run it before the new code serves a request. The contributions already kept have no
mark: when a step takes `distinct`, rebuild the projection of the quests with `tilttek:activity:rebuild`.

## Upgrading from 0.4

Until 0.5, the tables that `doctrine:migrations:diff` created on MySQL and MariaDB took the default collation of the
server, `utf8mb4_0900_ai_ci` on MySQL 8, which ignores case and accents. The identifiers and the codes now take
`utf8mb4_bin`: `doctrine:migrations:diff` writes the migration, `doctrine:migrations:migrate` runs it, and every row is
kept. It was tried on MySQL 8.4 and MariaDB 11.8. MySQL rewrites the tables and holds the writes meanwhile: choose a
quiet moment for large ones. On PostgreSQL and SQLite, which already compare the bytes, there is nothing to run.

Without the ORM, bring each table to its new columns in a migration of the application:

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\QuestsTables;

$manager = $connection->createSchemaManager();
$tables = QuestsTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**`utf8mb4_bin` ignores the spaces that end a text.** The bundle compares the lengths too: of two members whose
identifiers differ by these spaces only, neither reads, replaces nor erases what is the other's. A table keeps one of
the two under a key: writing the second throws `IdentifierTaken`, and the row of the first stays as it is.

A projection does not stop on this refusal: it logs the identifier as an error, skips the completion and goes on for the
others. Correct one of the two identifiers in your application and in the activity kept, then rebuild the projection. A
rebuild without a correction gives the same result. Any other error still stops the projection.

If a table holds both under one key, the migration stops on `Duplicate entry` without losing a row; rename or delete the
one with the spaces, then run it again. This query finds them; ask it of each table and column that names a member:

```sql
SELECT member FROM tilttek_quests_enrolment WHERE member LIKE '% ';
```

**What the collation had already confused stays to be repaired.** Only members whose identifiers differ by case or
accents are concerned, never numbers or UUIDs written one way. This query lists them, `app_user` and `id` being the
table and the column of the application's accounts; on MariaDB, name the default collation of the server instead:

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

The acceptance or the invitation of one replaced the other's, their progress was added together, and a quest
accomplished by one was not written for the other. After the migration, each row belongs to the identifier it holds:
`tilttek:activity:rebuild quests` accomplishes again what the activity earned, and the one who lost their acceptance or
their invitation needs it again.
