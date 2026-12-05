# tilttek/larp-economy

**Keep a LARP's coins in a double-entry ledger where every coin is traced, and reward the items players bring with
character points.**

tilttek/larp-economy is a plain PHP library on `tilttek/points`. The coins of the game live in a currency of the
`tilttek/points` ledger, where every movement has a source and a destination: the mint strikes them, they pass from a
character to a merchant, the bank or a guild chest, and they leave the game only into the sink — a tax, a fine. The
campaign also asks the players for items — six ribbons, forty candles — and grants character points for each unit
received.

- **One whole base unit, shown as coins**: 1 to 10 coins — gold, silver, copper —, each a whole multiple of the next
  smaller one, so every amount reads one way, in the fewest coins. The coin system is read from plain values, and the
  reader is fuzzed.
- **Every coin traced**: struck, paid and withdrawn under a key; a replayed call moves nothing, a key reused for
  another movement is a named conflict, and a purse never goes below zero, checked and written in one step.
- **An audit**: what was struck less what was withdrawn is in circulation; the purses listed are set against it.
- **Donations in exact counts**: a need asks for an exact quantity; pledges come in whole lots — a bag of four — or
  divisible; the matcher finds the pledges that make the rest exactly, in the fewest pledges, oldest first.
- **Points granted once**: a pledge received grants its donor the points of its units through `Points::grant()` under a
  key of the need and the pledge, and a call replayed after a cut grants nothing again.
- **Never real money**: the coins of the game cannot be bought, sold or exchanged for money.
- **Worker-safe**: immutable values, stateless services, events that name identifiers only.

## Status

| Part | State |
|---|---|
| `CoinSystem`, `Denomination`, `Coins` and their plain-value form | Implemented and tested, fuzzed |
| `Holder`: characters and holders the game plays | Implemented and tested |
| `Economy`: mint, pay, withdraw, balance, purse, statement, circulation, audit | Implemented and tested |
| `Need`, `Pledge`, `PledgeState` and their stored forms | Implemented and tested, the pledge fuzzed |
| `LotMatcher`, `LotMatch`, `Allocation` | Implemented and tested against an exhaustive search |
| `DonationDrive`: status, accept, accept the suggestion, receive | Implemented and tested |
| Events `CoinsMoved`, `PledgeAccepted`, `DonationReceived` | Implemented and tested |
| The bundle: configuration, tables, screens, erasure | Planned, in `larp-economy-bundle` |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements, installing and wiring. |
| [Coins](doc/coins.md) | The coin system, purses, minting, paying, withdrawing, statements and the audit. |
| [Donations](doc/donations.md) | Needs, pledges, exact matches, accepting and receiving, points granted once. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and what is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests, the fuzz targets and the benchmark. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/larp-economy
```

```php
use Tilttek\LarpEconomy\CoinSystem;
use Tilttek\LarpEconomy\Economy;
use Tilttek\LarpEconomy\Holder;

$system = CoinSystem::fromArray(['currency' => 'crowns', 'coins' => ['gold' => 100, 'silver' => 10, 'copper' => 1]]);
$economy = new Economy($ledger, $clock, $dispatcher, $system);   // the Ledger of tilttek/points

$aria = Holder::character($characterReference);
$merchant = Holder::npc('merchant');

$economy->mint($aria, 1237, 'game-12/start/aria');              // struck once, whatever the retries
$economy->pay($aria, $merchant, 30, 'game-12/sale/81f2');      // refused if the purse does not hold it
$economy->purse($aria)->toArray();                             // ['gold' => 12, 'silver' => 0, 'copper' => 7]
$economy->audit($aria, $merchant)->isBalanced();               // true: every coin is in a purse listed
```

## Requirements

PHP 8.5 or later; `tilttek/points` for the ledger and the points, `phil/resource` for the characters, `psr/clock` and
`psr/event-dispatcher`.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
