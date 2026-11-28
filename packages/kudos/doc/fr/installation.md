<!-- phil-dev source-sha256=a8f3f3245274e538cc01b6275e5fb2c5dcdcd6e709b109ba0e20935f24938c22 -->
# Installation

## Prérequis

- PHP 8.5 ou une version plus récente.
- `tilttek/activity`, le journal où les remerciements sont enregistrés.
- `phil/resource`, dont les références désignent les membres et les objets.
- Une horloge `psr/clock`, comme `symfony/clock`.
- `symfony/lock`, facultatif, pour `Lock\SymfonyGiverLock` quand l'application exécute plusieurs processus.

## Installer

```sh
composer require tilttek/kudos
```

## Câbler la bibliothèque

`Kudos` reçoit le journal et l'horloge de l'application ; tout le reste a une valeur par défaut :

```php
use Tilttek\Kudos\Kudos;
use Tilttek\Kudos\Limits;
use Tilttek\Kudos\Lock\SymfonyGiverLock;
use Tilttek\Kudos\Messages;
use Tilttek\Kudos\TimeZone\SiteTimeZone;

$kudos = new Kudos(
    $journal,                              // Tilttek\Activity\Journal
    $clock,                                // Psr\Clock\ClockInterface
    Messages::defaults(),                  // the closed list of messages
    new Limits(daily: 5, perReceiver: 3),  // five a day, three to one member in seven days
    $preferences,                          // Contract\KudosPreferences; Preferences\AcceptAll by default
    new SiteTimeZone(new DateTimeZone('America/Toronto')), // Contract\MemberTimeZones; UTC by default
    [$observer],                           // Contract\KudosObserver, told of thanks given and cancelled
    new SymfonyGiverLock($lockFactory),    // Contract\GiverLock; Lock\InMemoryGiverLock, within one process, by default
);
```

Quand le journal déclare ses verbes, la déclaration inclut `kudos.given` (`Kudos::VERB`), ou `kudos.*`.

`Kudos` ne garde aucun état entre deux appels : une seule instance sert toutes les requêtes, en mode *worker* comme en
mode requête. Le journal et les ports qu'il reçoit tiennent aussi cette promesse.
