<!-- phil-dev source-sha256=a3c829c90bd416024dd4cba958cee8ae037f553671a8e00005f320fd190c02d0 -->
# Installation

```sh
composer require tilttek/larp-economy
```

Le paquet demande PHP 8.5 ou plus récent, `tilttek/points`, `phil/resource`, `psr/clock` et `psr/event-dispatcher`. Il
ne contient aucun bundle : une application construit elle-même les deux services, ou laisse son conteneur le faire.

## Câblage

```php
use Tilttek\LarpEconomy\CoinSystem;
use Tilttek\LarpEconomy\Donation\DonationDrive;
use Tilttek\LarpEconomy\Economy;
use Tilttek\Points\Points;

$economy = new Economy($ledger, $clock, $dispatcher, CoinSystem::fromArray($configuration));
$drive = new DonationDrive(new Points($ledger, $clock, $currencies), $dispatcher);
```

- `$ledger` est le `Ledger` de `tilttek/points` : `InMemoryLedger` dans les tests, le grand livre Doctrine de
  `tilttek/points-bundle` dans une application. Les pièces et les points de personnage peuvent le partager : les
  pièces ont leur propre monnaie et des clés qui commencent par `larp-economy.coins:`.
- La monnaie du système de pièces est un code de monnaie du grand livre ; la monnaie des points d'un besoin est l'une
  des `Currencies` données à `Points`, celle par défaut quand le besoin n'en nomme aucune.
- `$clock` est une horloge PSR-20 et `$dispatcher` un répartiteur PSR-14 ; les événements ne nomment que des
  identifiants.
