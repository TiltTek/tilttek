# Writing a store

An application that keeps its exchanges elsewhere than in memory or in the bundle's tables implements the stores. Each
contract is also a test case in the library's tests — `ReservationStoreTestCase`, `TransferLogTestCase`,
`OfferStoreTestCase` — that a store's test extends.

## `ReservationStore`

- `add()` writes a reservation, `paying`, once per key — false when the key is there — and checks the units of the
  reward's paying, reserved and confirmed reservations against the stock and the member's limit **in the same step**,
  so that two members never get the last unit: under a lock, or in one statement. Under a lock, the count reads the
  current state, not a snapshot taken before the lock (a locking read on MySQL in `REPEATABLE READ`).
- `transition()` moves a reservation from one status to another only while it is in the first — a compare-and-set,
  such as `UPDATE … SET status = ? WHERE key = ? AND status = ?` — and says whether this call did: `paying` to
  `reserved` once its points are paid, an open status to `confirmed`, `cancelled` or `expired`, with the moment it was
  settled.
- `discard()` deletes a reservation still paying; `held()`, `due()` — the paying and reserved reservations past their
  lifetime —, `ofMember()` and `eraseMember()` read and erase.

## `TransferLog`

`record()` writes a transfer once per key; `given()` sums what a member gave in a currency over a period; `ofMember()`,
`latest()` and `eraseMember()` read and erase.

## `OfferStore`

- `open()` writes an offer once per key — false when the key is there — and holds its offered items **in the same
  step**, refusing with `Refusal::AlreadyHeld` an item another open offer holds.
- `close()` moves an offer out of `open` only while it is open, releases its items, and says whether this call did.
- `lockProposer()` keeps the offers of a proposer from opening side by side until the transaction it runs in ends: a
  second call for the same proposer waits for that end. `Trades` calls it inside its `Transaction`, then counts the
  proposer's offers with `made()` and opens the new one, so the count it checks the allowance against stays true until
  the offer is written. A store in a database updates a row per proposer — `SELECT … FOR UPDATE`, or an `UPDATE` of a
  lock row inserted first when missing — on the transaction's connection; a store kept for one process does nothing.
- `holder()`, `made()`, `due()`, `ofMember()` and `eraseMember()` read and erase.

## `Transaction` and `Inventory`

A `Transaction` runs the steps of an acceptance, a counter-offer, a transfer, and a reservation settled with its refund
as one unit; with a database, one of its transactions, where the ledger of points and the inventory write too. An
`Inventory` tells an item's owner and whether it may change hands, and moves the items of an accepted trade all
together, refusing with `Refusal::NotOwned` an item that no longer belongs to its giver.
