<!-- phil-dev source-sha256=69e9cc7a2d3ff595950e318ad8d146b70c7b819aeff5bb404301f33fcd487cf9 -->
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

`Kudos` reçoit le journal, l'horloge et le magasin d'avis de l'application ; tout le reste a une valeur par défaut :

```php
use Tilttek\Kudos\Kudos;
use Tilttek\Kudos\Limits;
use Tilttek\Kudos\Lock\SymfonyGiverLock;
use Tilttek\Kudos\Messages;
use Tilttek\Kudos\TimeZone\SiteTimeZone;

$kudos = new Kudos(
    $journal,                              // Tilttek\Activity\Journal
    $clock,                                // Psr\Clock\ClockInterface
    $notices,                              // Contract\KudosNotices, in a store the processes share
    Messages::defaults(),                  // the closed list of messages
    new Limits(daily: 5, perReceiver: 3),  // five a day, three to one member in seven days
    $preferences,                          // Contract\KudosPreferences; Preferences\AcceptAll by default
    new SiteTimeZone(new DateTimeZone('America/Toronto')), // Contract\MemberTimeZones; UTC by default
    [$observer],                           // Contract\KudosObserver, told of thanks given and cancelled
    new SymfonyGiverLock($lockFactory),    // Contract\GiverLock; Lock\InMemoryGiverLock, within one process, by default
);
```

`$notices` n'a pas de valeur par défaut : `Notices\InMemoryKudosNotices` perd avec son processus ce que les observateurs
ont encore à apprendre ; il sert aux tests et à une application d'un seul processus de longue durée. Toute autre
application écrit un magasin, comme le montrent les [points d'extension](extension-points.md#les-avis).

Quand le journal déclare ses verbes, la déclaration inclut `kudos.given` (`Kudos::VERB`), ou `kudos.*`.

`Kudos` ne garde aucun état entre deux appels : une seule instance sert toutes les requêtes, en mode *worker* comme en
mode requête. Le journal et les ports qu'il reçoit tiennent aussi cette promesse.
