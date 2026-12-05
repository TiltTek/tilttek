# Installation

```sh
composer require tilttek/larp-economy
```

The package needs PHP 8.5 or later, `tilttek/points`, `phil/resource`, `psr/clock` and `psr/event-dispatcher`. It
holds no bundle: an application builds the two services itself, or lets its container do it.

## Wiring

```php
use Tilttek\LarpEconomy\CoinSystem;
use Tilttek\LarpEconomy\Donation\DonationDrive;
use Tilttek\LarpEconomy\Economy;
use Tilttek\Points\Points;

$economy = new Economy($ledger, $clock, $dispatcher, CoinSystem::fromArray($configuration));
$drive = new DonationDrive(new Points($ledger, $clock, $currencies), $dispatcher);
```

- `$ledger` is the `Ledger` of `tilttek/points`: `InMemoryLedger` in tests, the Doctrine ledger of
  `tilttek/points-bundle` in an application. The coins and the character points may share it: the coins use their own
  currency and keys starting with `larp-economy.coins:`.
- The currency of the coin system is a currency code of the ledger; the currency of the points of a need is one of the
  `Currencies` given to `Points`, the default one when the need names none.
- `$clock` is a PSR-20 clock and `$dispatcher` a PSR-14 dispatcher; the events name identifiers only.
