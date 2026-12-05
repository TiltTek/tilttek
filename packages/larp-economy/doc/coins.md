# Coins

## The coin system

The coins of a game are a display of one whole base unit, kept in a currency of the `tilttek/points` ledger:

```php
$system = CoinSystem::fromArray(['currency' => 'crowns', 'coins' => ['gold' => 100, 'silver' => 10, 'copper' => 1]]);
$system->split(1237)->toArray();                                  // ['gold' => 12, 'silver' => 3, 'copper' => 7]
$system->value(new Coins(['gold' => 2, 'copper' => 3]));         // 203
$system->toArray();                                               // the same plain values, largest coin first
```

A system holds 1 to 10 coins, of distinct values from 1 to 1 000 000 000 base units; the smallest is worth 1, and each
coin is a whole multiple of the next smaller one. With these rules the largest coins first give the fewest coins, and
every amount reads one way. A coin code is 1 to 32 lower-case letters, digits and `_`, starting with a letter. An
amount is 0 to 10¹⁵ base units, the largest movement of the ledger.

## Purses

`Holder::character($reference)` is a character, through the reference of its sheet — any kind but `npc` —, and holds
the member account of that reference. `Holder::npc('merchant')` is a holder the game plays — a merchant, the bank, a
guild chest —, and holds the account `redemption:larp-economy.npc.merchant`. `toString()` writes `character:7` or
`npc:merchant`, and `fromString()` reads it back.

## Moving coins

```php
$economy->mint($aria, 500, 'game-12/start/aria', 'game-start');   // from the mint
$economy->pay($aria, $merchant, 30, 'game-12/sale/81f2');        // from purse to purse
$economy->withdraw($aria, 10, 'game-12/tax/aria', 'tax');        // into the sink
```

- **Under a key**: 1 to 200 bytes without whitespace, chosen by the application — the request, the sale, the quest.
  The same call replayed returns the movement written the first time, with `new` false, moves nothing and dispatches
  nothing; a key already written for another movement raises `CoinMovementConflict`.
- **Never below zero**: a payment or a withdrawal larger than the purse raises `InsufficientCoins`; the check and the
  write are one step of the ledger (`appendCovered()`), which no concurrent payment slips between. The mint has no
  such bound.
- **A cause**, optional: 1 to 255 bytes without control characters, kept with the movement.
- `CoinsMoved` names the key and the two accounts, once per movement written.

## Reading

- `balance($holder)` is the purse in base units, `purse($holder)` the same in the fewest coins.
- `statement($holder, $after, $limit)` lists the movements of the purse after a ledger position, oldest first, 1 to
  1 000 at a time: the amount, above zero for what came in, the account on the other side, the moment and the cause.
- `circulation()` is what the mint struck, what the sink received, and the difference: the coins in circulation.
- `audit(...$holders)` reads up to 10 000 purses and sets their sum against the circulation: when the purses listed
  are every purse of the game, a balanced audit shows that no coin appeared or vanished.

## Never real money

The coins are a currency of the game: no part of the package buys, sells or exchanges them for money, and an
application should not either.
