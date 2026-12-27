# The ledger in the database

## The tables

| Table | Columns | Indexes |
|---|---|---|
| `tilttek_points_movement` | `position` (auto-increment), `movement_key` (400), `kind` (16), `currency` (32), `debit` and `credit` (340), `amount` (bigint), `occurred_at`, `recorded_at`, `cause` (255, null), `reverses` (400, null) | unique `movement_key`; `debit, currency`; `credit, currency`; `cause`; `kind, occurred_at` |
| `tilttek_points_lock` | `account` (340), `currency` (32), `payments` (bigint) | primary key on `account, currency` |
| `tilttek_points_lots` | `account` (340), `currency` (32), `position` (bigint), `lots` (text, JSON) | primary key on `account, currency` |

The ledger has no balance column: a balance is the sum of an account's movements, computed in SQL. A lock row holds
no amount either: it counts the payments and the expiries made from the account, and exists so that each one can lock
it. A row of `tilttek_points_lots` is the checkpoint of an account's lots that the expiry kept: the position it stands
at and, as JSON, the lots with points left, the debt and what each open hold took from the lots; it is replaced only by
a checkpoint at a later position, deleted with the member's movements, and deleted for every account when the derived
movements are forgotten.

## Written once

`DbalLedger` looks the key up first; when it is not there, it inserts the movement by a statement that writes nothing
if another process wrote the same key in between, without aborting the transaction around it:

| Platform | Insertion |
|---|---|
| PostgreSQL | `INSERT … ON CONFLICT (movement_key) DO NOTHING` |
| MySQL, MariaDB | `INSERT IGNORE …` |
| SQLite | `INSERT OR IGNORE …` |
| Others | `INSERT …`, whose unique violation in such a race reaches the caller |

The movement is then read back: the caller gets the row the database kept, and `MovementConflict` when that row is
another movement.

## Payments

A spending or a transfer runs in a transaction that inserts the payer's lock row if it is missing, then updates it —
the update holds the row's write lock on PostgreSQL, MySQL, MariaDB and SQL Server, and SQLite's lock of the whole
database, until the transaction ends —, and only then looks for the movement's key, computes the balance, and writes
the movement only if the balance covers it. Two payments from the same account at the same moment are checked one after
the other, and the second one reads the movements the first one committed; a lock row that cannot be updated stops the
payment with a `LogicException`.

On MySQL and MariaDB, whose default isolation, REPEATABLE READ, holds a transaction's reads to the snapshot of its first
read, the payment's transaction runs at READ COMMITTED. A payment made inside a transaction the application already
opened cannot change its isolation: it reads the movement and the balance with `LOCK IN SHARE MODE`, which reads the
latest committed rows whatever the transaction read before. From MariaDB 11.6.2, whose `innodb_snapshot_isolation` is on
by default, a payment there fails with a `DeadlockException` when another process paid from the account since the
transaction's first read: run the transaction again.

## Expiries

An expiry takes the same lock row as a payment, then counts the account's movements in the currency after the
position its lots were read up to, and writes the expiry only when there are none: a spending that slipped in between
sends the expiry back to read the lots again. On MySQL and MariaDB, it reads at READ COMMITTED, or through
`LOCK IN SHARE MODE` inside a transaction the application opened, as a payment does.

## Dates

Moments are written in UTC, to the second, and read back in UTC. The bounds of a cap's period are compared in UTC too,
whatever the timezone they were computed in.

## Rows that do not read

A row whose amount or position is not an integer, whose text column is not text, or whose values the library refuses
— an unknown kind, a negative amount — raises an exception rather than being read as something else.

## Upgrading from 0.3

Until 0.4, the tables that `doctrine:migrations:diff` created on MySQL and MariaDB took the default collation of the
server, `utf8mb4_0900_ai_ci` on MySQL 8, which ignores case and accents. The identifiers and the codes now take
`utf8mb4_bin`: `doctrine:migrations:diff` writes the migration, `doctrine:migrations:migrate` runs it, and every row is
kept. It was tried on MySQL 8.4 and MariaDB 11.8. MySQL rewrites the tables and holds the writes meanwhile: choose a
quiet moment for large ones. On PostgreSQL and SQLite, which already compare the bytes, there is nothing to run.

Without the ORM, bring each table to its new columns in a migration of the application:

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\PointsBundle\Infrastructure\Doctrine\PointsTables;

$manager = $connection->createSchemaManager();
$tables = PointsTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**`utf8mb4_bin` ignores the spaces that end a text.** The bundle compares the lengths too: of two members whose
identifiers differ by these spaces only, neither reads, replaces nor erases what is the other's. The two share the lock
row of their payments, which only makes one wait for the other, and the first alone keeps its lots ahead of time: those
of the second are counted from its movements each time. If a table holds both under one key, the migration stops on
`Duplicate entry` without losing a row; rename or delete the one with the spaces, then run it again. This query finds
them; ask it of each table and column that names a member:

```sql
SELECT credit FROM tilttek_points_movement WHERE credit LIKE '% ';
```

**What the collation had already confused stays to be repaired.** Only members whose identifiers differ by case or
accents are concerned, never numbers or UUIDs written one way. This query lists them, `app_user` and `id` being the
table and the column of the application's accounts; on MariaDB, name the default collation of the server instead:

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Each movement kept its own row, under the account it was written for. Until the migration, the balance of either was the
sum of the points of both, and either could spend them: from the migration on, each balance is its own, and may be
negative for the one who spent the points of the other. The lots kept for the expiry held the points of both: delete
them all after the migration, the next expiry reads them again from the movements.

```sql
DELETE FROM tilttek_points_lots;
```

A movement whose key differs from another's by case or accents only was refused, or not written: rebuild those the
activity earned with `tilttek:activity:rebuild points`, which also deletes the lots.
