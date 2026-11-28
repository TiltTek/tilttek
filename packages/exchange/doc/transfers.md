# Transfers

When the application allows it, members give each other points: `Transfers::transfer($from, $to, $amount, $key,
$currency)` checks the guards ([Guards](guards.md)), moves the points by a transfer of the ledger under
`exchange:transfer:` and the key — which never makes the giver's balance negative —, then writes the transfer to the
journal. The points and the journal are written in one run of the `Transaction` given as the last argument of the
constructor, where the allowance is counted again after the points move: with a database, a transfer running beside
this one has then committed its line, and two transfers cannot pass the allowance together. `ImmediateTransaction`,
the default, runs the steps as they come, for the stores in memory.

```php
$transfers->transfer($member, $friend, 50, 'gift:2026-11-07:44');
```

The same key gives once: asked again, the transfer already written is returned, the guards and the clock aside; the
same key for another transfer is an `ExchangeConflict`.

## The journal

The `TransferLog` keeps every transfer: `journal($limit)` gives the latest of every member, newest first, 50 unless
asked otherwise and at most 1000 — what a moderator examines —; `ofMember($member)` gives those a member gave or
received, oldest first; `given($member, $currency)` gives what a member gave over the allowance's current period, or
ever without an allowance.
