# The database

## The tables

| Table | One row per | Holds |
|---|---|---|
| `tilttek_collections_copy` | Copy identifier | The item, the owner, the source, when, whether tradable, whether moved and whether foil |
| `tilttek_collections_claim` | Key a copy was given under | The copy, and the member it was given to |
| `tilttek_collections_completion` | Set, member and foil or not | When the member completed the set, or its foil set, first |
| `tilttek_collections_opening` | Opening key | The member, the pack, the seed, its commitment, the client seed, the items and the copies as JSON lists, when |
| `tilttek_collections_choice` | Member and number of sides | The copy the member rolls |
| `tilttek_collections_daily` | Day (`Y-m-d`) | The item and why: `rule`, `drawn` or `chosen` |
| `tilttek_collections_definition` | Kind and code | The definition as JSON, and its position among those of its kind |
| `tilttek_collections_loot` | Activity | The member, the day counted against the cap, the verb, the item, the seed of the draw, the copy, when |

Dates are written in UTC, to the second.

This version adds the `foil` columns of `tilttek_collections_copy` and `tilttek_collections_completion`, false for the
rows already there, puts `foil` in the primary key of the completions, and adds `tilttek_collections_loot`: generate
the migration with `doctrine:migrations:diff` and run it before deploying.

The keys leave `tilttek_collections_copy` for `tilttek_collections_claim`. In the generated migration, between the
creation of the new table and the removal of the column `copy_key`, carry over the keys of the copies that never changed
hands:

```sql
INSERT INTO tilttek_collections_claim (copy_key, copy, member)
SELECT copy_key, id, owner FROM tilttek_collections_copy WHERE moved = FALSE;
```

The key of a copy already traded is dropped on purpose: its first member is no longer known, so it could never be
erased with them. That key may give a copy again. A copy given before this version keeps its identifier, which derives
from its key; only the copies given from now on have one drawn at random.

## Concurrency

The key of a copy, a completion and an opening are inserted by a statement that writes nothing when the row is already
there (`ON CONFLICT DO NOTHING` on PostgreSQL, `INSERT IGNORE` on MySQL and MariaDB, `INSERT OR IGNORE` on SQLite; a
plain insertion elsewhere, whose unique violation reaches the caller): two processes giving the same key give one copy.
An opening is inserted with no copies, which reserves its key before any copy is given, and its copies are written by an
update once given: of two processes opening the same key, only the one whose insertion wrote gives copies. A copy
changes hands by an update that names its expected owner, so that two trades of the same copy cannot both pass; run a
trade in a transaction of the connection, as `tilttek/exchange-bundle` does, so that a refused copy rolls the whole
trade back.

## The catalog in the database

With `catalog: doctrine`, `DbalCatalog` serves the catalog from `tilttek_collections_definition` and is the
`WritableCatalog` service: `define(DefinitionKind::Item, 'pirate', [...])` adds or replaces a definition,
`remove(DefinitionKind::Item, 'pirate')` removes one, and the catalog that results is checked whole before anything is
written — an item whose rarity is gone, a pack with nothing to draw, is refused. A definition keeps the position it was
first defined at, so that the rarities keep their order. Define a set before the items that belong to it; a set
without items yet is never complete.

## Upgrading from 0.3

Until 0.4, the tables that `doctrine:migrations:diff` created on MySQL and MariaDB took the default collation of the
server, `utf8mb4_0900_ai_ci` on MySQL 8, which ignores case and accents. The identifiers now take `utf8mb4_bin`:
`doctrine:migrations:diff` writes the migration, `doctrine:migrations:migrate` runs it, and every row is kept. It was
tried on MySQL 8.4 and MariaDB 11.8. The server rewrites the tables and holds the writes meanwhile: choose a quiet
moment for large ones. On PostgreSQL and SQLite, which already compare the bytes, there is nothing to run.

Without the ORM, bring each table to its new columns in a migration of the application:

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\CollectionsTables;

$manager = $connection->createSchemaManager();
$tables = CollectionsTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**`utf8mb4_bin` ignores the spaces that end a text.** The bundle compares the lengths too: of two identifiers that
differ by these spaces only, neither reads, replaces nor erases what is the other's. A key the first already took is
refused to the second with `IdentifierTaken`, and nothing is written.

A projection does not stop on this refusal: it logs the identifier as an error, skips the set completed and goes on for
the others. Correct one of the two identifiers in your application and in the activity kept, then rebuild the
projection. A rebuild without a correction gives the same result. Any other error still stops the projection.

If a table holds both under one key, the migration stops on `Duplicate entry` without losing a row; rename or delete the
one with the spaces, then run it again. This query finds them; ask it of each table and column that holds an identifier
of the application:

```sql
SELECT owner FROM tilttek_collections_copy WHERE owner LIKE '% ';
```

**What the collation had already confused stays to be repaired.** Only identifiers that differ by case or accents are
concerned, never numbers or UUIDs written one way. This query lists them, `app_user` and `id` being the table and the
column of the application's accounts; on MariaDB, name the default collation of the server instead:

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Each copy kept its own owner. The completion of a set and the choice of a die had one row for both members, under the
identifier written first: that row stays with it, and the other member has none until they complete the set again or
choose their dice.
