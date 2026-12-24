<!-- phil-dev source-sha256=ede119cf7e8f6a8415f5a2b44684d9db7b5c69ca408c519ad96cce825150a343 -->
# Installation

## Prérequis

- PHP 8.5 ou une version plus récente, avec `mbstring`.
- `tilttek/dice` 0.4, dont un décompte lit les dés lancés, et `tilttek/dice-probability` 0.2, dont les distributions
  exactes donnent les faces d'un dé équitable.
- Une implémentation de `psr/clock`, comme `symfony/clock`.

## Installer

```sh
composer require tilttek/dice-jail
```

## Câbler la bibliothèque

```php
use Symfony\Component\Clock\NativeClock;
use Tilttek\DiceJail\Jail\Warden;
use Tilttek\DiceJail\Statistics\DieAssessor;
use Tilttek\DiceJail\Statistics\Explanation;
use Tilttek\DiceJail\Statistics\GoodnessOfFit;

$warden = new Warden($jailStore, new NativeClock());     // Contract\JailStore: the history of each die
$assessor = new DieAssessor($rollSource);                // Contract\RollSource: the rolls of each die
$test = new GoodnessOfFit();
$explanation = new Explanation();
```

Aucun ne garde d'état entre deux appels : une seule instance sert donc toutes les requêtes d'un *worker*.
`Store\InMemoryJailStore` et `Store\InMemoryRollSource` gardent tout dans le processus, pour les tests et les scripts ;
leur `reset()` les vide.
