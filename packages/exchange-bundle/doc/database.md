# The exchanges in the database

## The tables

| Table | Holds |
|---|---|
| `tilttek_exchange_reward` | The catalogue, with `catalog: doctrine`: code, price, currency, stock, period, limit, conditions as a JSON list |
| `tilttek_exchange_reservation` | One row per reservation, its key the primary key |
| `tilttek_exchange_stock_lock` | One row per reward with a stock or a limit, updated by each reservation to hold its lock |
| `tilttek_exchange_transfer` | The journal of transfers, its position an auto-increment, its key unique |
| `tilttek_exchange_offer` | One row per offer, its key the primary key |
| `tilttek_exchange_offer_item` | The items of each offer, in order on each side |
| `tilttek_exchange_hold` | One row per item an open offer holds, the item the primary key |
| `tilttek_exchange_proposer_lock` | One row per member who made an offer, a SHA-256 hash of their reference the primary key, updated by each offer to hold its lock |

`ExchangeSchemaListener` adds them to the schema the ORM generates for the exchanges' connection, the catalogue's table
only with `catalog: doctrine`, so that `doctrine:migrations:diff` writes them and `doctrine:schema:validate` does not
ask to drop them.

## Written once, under a lock

- A reservation of a reward with a stock or a limit runs in a transaction that first updates the reward's lock row,
  which holds the row's write lock — or SQLite's lock of the whole database — until the transaction ends: two
  reservations of the same reward count the units held one after the other. On MySQL and MariaDB the count is a
  locking read (`FOR UPDATE`): in `REPEATABLE READ` a plain read sees the snapshot of the transaction's first read,
  taken before the lock or by an enclosing transaction, and would miss a reservation written meanwhile.
  From MariaDB 11.6.2, whose `innodb_snapshot_isolation` is on by default, a reservation inside a transaction the
  application opened fails with a `DeadlockException` when another process reserved the reward since that
  transaction's first read: run the transaction again.
- Rows that must be written once are inserted by a statement that writes nothing when the key is there:
  `ON CONFLICT DO NOTHING` on PostgreSQL, `INSERT IGNORE` on MySQL and MariaDB, `INSERT OR IGNORE` on SQLite; a plain
  insertion elsewhere, whose unique violation reaches the caller.
- An offer, and a counter-offer, runs in a `DbalTransaction` that first updates its proposer's row of
  `tilttek_exchange_proposer_lock`, inserted first when there is none: two offers of the same member count their offers
  against the allowance one after the other. `DbalOfferStore::lockProposer()` refuses to run outside a transaction of
  the connection, where the lock would be released at once. The row names the member by a hash only, and is deleted
  when the member is erased.
- An offer holds each offered item by inserting it into `tilttek_exchange_hold`: an item another open offer holds is
  refused and the offer's transaction rolled back.
- A reservation leaves `paying` and then `reserved`, and an offer leaves `open`, by an update that names the status it
  leaves: only one process moves it. A paying reservation is written before its points are spent and becomes
  reserved once they are.

Moments are columns of the type `datetime_utc_immutable`, and their parameters are bound with it: a moment of any
zone is stored in UTC, to the second, compared in UTC, and read back in UTC.

## One transaction

`DbalTransaction` runs in one transaction of the connection the steps that write on more than one store, or that count
under a lock: an offer — the proposer locked, the allowance counted again, the offer opened —, an acceptance — the offer
closed, the points moved, the items changed hands — and a counter-offer; a transfer — the points moved and the line of
the journal, with the allowance counted again once the ledger holds the giver's lock —; a reservation cancelled or
expired and its points given back. The ledger of `tilttek/points-bundle` and the inventory of the trades take part only
on that same connection, so the bundle checks it when the container is compiled (`OneConnectionPass`), and refuses:

- a ledger of points on another connection, or in memory (`store: memory`), while the exchanges are kept on a
  connection;
- an inventory that tells, with the tag `tilttek_exchange.connection`, that it is kept on another connection or in
  memory.

A service tagged `tilttek_exchange.connection` gives the name of its DBAL connection in the attribute `connection`,
or null when it keeps its state in memory:

```php
$container->register(CardInventory::class)
    ->addTag('tilttek_exchange.connection', ['connection' => 'default']);
```

An untagged service is read by its arguments: a DBAL connection among them is its connection. A service that names
none is left to the application, which then keeps it on the exchanges' connection itself; `CollectionsInventory` of
`tilttek/collections-bundle` carries the tag.

## Upgrading from 0.3

Until 0.4, the tables that `doctrine:migrations:diff` created on MySQL and MariaDB took the default collation of the
server, `utf8mb4_0900_ai_ci` on MySQL 8, which ignores case and accents. The identifiers and the codes now take
`utf8mb4_bin`: `doctrine:migrations:diff` writes the migration, `doctrine:migrations:migrate` runs it, and every row is
kept. It was tried on MySQL 8.4 and MariaDB 11.8. MySQL rewrites the tables and holds the writes meanwhile: choose a
quiet moment for large ones. On PostgreSQL and SQLite, which already compare the bytes, there is nothing to run.

Without the ORM, bring each table to its new columns in a migration of the application:

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\ExchangeBundle\Infrastructure\Doctrine\ExchangeTables;

$manager = $connection->createSchemaManager();
$tables = ExchangeTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

Add `catalog: false` when the catalogue is not kept in the database: its table does not exist.

**`utf8mb4_bin` ignores the spaces that end a text.** The bundle compares the lengths too: of two members whose
identifiers differ by these spaces only, neither reads, replaces nor erases what is the other's. Two such items are
never held at once: the offer that would hold the second is refused with `ExchangeRefused`, for `Refusal::AlreadyHeld`.
If a table holds both under one key, the migration stops on `Duplicate entry` without losing a row; rename or delete the
one with the spaces, then run it again. This query finds them; ask it of each table and column that names a member:

```sql
SELECT member FROM tilttek_exchange_reservation WHERE member LIKE '% ';
```

**What the collation had already confused stays to be repaired.** Only members whose identifiers differ by case or
accents are concerned, never numbers or UUIDs written one way. This query lists them, `app_user` and `id` being the
table and the column of the application's accounts; on MariaDB, name the default collation of the server instead:

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Each reservation, transfer and offer kept its own row, under the member who made it, and is read apart from the
migration on. Until then, the units of one counted against the limits of the other, each saw the exchanges of the other,
and an erasure or an export reached both. A key or an item that differs from another by case or accents only was taken
for it: a second reservation under such a key was not written, and an item could not be offered while the other was
held.
