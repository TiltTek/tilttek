# Upgrading

## A game store of your own

Since 0.7, `GameRecord` holds the moment the countdown reaches zero, in `$deadline`. If you wrote a `GameStore`, give it
in `find()`: otherwise a team that withdraws its consent while its game runs, once the room left the catalog, takes that
moment away, and the game no longer ends on its own when the room comes back. The stores of the bundle give it; there is
no migration.

## The collation of the identifiers

Until 0.6, the tables that `doctrine:migrations:diff` created on MySQL and MariaDB took the default collation of the
server, `utf8mb4_0900_ai_ci` on MySQL 8, which ignores case and accents. The identifiers now take `utf8mb4_bin`:
`doctrine:migrations:diff` writes the migration, `doctrine:migrations:migrate` runs it, and every row is kept. It was
tried on MySQL 8.4 and MariaDB 11.8. The server rewrites the tables and holds the writes meanwhile: choose a quiet
moment for large ones. On PostgreSQL and SQLite, which already compare the bytes, there is nothing to run.

Without the ORM, bring each table to its new columns in a migration of the application:

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\EscapeRoomBundle\Infrastructure\Doctrine\EscapeRoomTables;

$manager = $connection->createSchemaManager();
$tables = EscapeRoomTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**`utf8mb4_bin` ignores the spaces that end a text.** The bundle compares the lengths too: of two identifiers that
differ by these spaces only, neither reads, replaces nor erases what is the other's. Two sessions share the row that
locks their bookings, which only makes one wait for the other; a booking whose identifier another one took is refused
with `InvalidRoom`. If a table holds both under one key, the migration stops on `Duplicate entry` without losing a row;
rename or delete the one with the spaces, then run it again. This query finds them; ask it of each table and column that
holds an identifier of the application:

```sql
SELECT party FROM tilttek_escape_room_booking WHERE party LIKE '% ';
```

**What the collation had already confused stays to be repaired.** Only identifiers that differ by case or accents are
concerned, never numbers or UUIDs written one way. This query lists them, `app_user` and `id` being the table and the
column of the application's accounts; on MariaDB, name the default collation of the server instead:

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Each game, result and booking kept the team, the party and the session it was written for. Until the migration, the
seats of two such sessions were counted together, and one of them could be refused a booking it had room for.

## The revision of the games

`tilttek_escape_room_game` gains a column, `revision`: 0 when a game starts, one more at each write. A move writes the
game back only at the revision it read it, and a result is written only while its game is at the revision it copies;
see [Games](games.md). The schema listener adds the column to the schema the ORM generates, with the default 0, which
the games already kept take:

```sh
bin/console doctrine:migrations:diff
```

```php
// PostgreSQL; the migration Doctrine generates for another platform gives its own type.
public function up(Schema $schema): void
{
    $this->addSql('ALTER TABLE tilttek_escape_room_game ADD revision BIGINT DEFAULT 0 NOT NULL');
}
```

An application's own `GameStore` replaces `save()` by `create()` and `update()`, returns a `GameRecord` from `find()`,
and moves the revision on in `eraseTeam()`; its `ResultStore` drops `consent()` and takes the revision in `record()`.
See [Extension points](extension-points.md).

## The topics renewed at each period

The topic of a game now ends with the number of its period (see [Real time](real-time.md#the-updates)), and the token of
a subscription expires with it. An application that subscribes to the topic itself, rather than through the screens,
takes it from `EscapeRoomTopics::topic()`, which now takes the moment, and renews it before
`EscapeRoomTopics::expiresAt()`. The Stimulus controllers of the bundle renew the subscription of their screens; an
application that overrides `screen.html.twig` or `console.html.twig` keeps their values `renew-url` and `renew-in`.

## The limit of the guesses

Games kept in Doctrine count their guesses in a store every worker reads: without `symfony/rate-limiter`, the
configuration names a `guess_limiter`, or the container is not built.
