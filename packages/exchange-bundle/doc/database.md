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
