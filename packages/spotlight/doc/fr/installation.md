<!-- phil-dev source-sha256=9d59836615639341501d816e24e20baeaeaf13f244e34ab2152d65c80d30726a -->
# Installation

```sh
composer require tilttek/spotlight
```

Le paquet exige PHP 8.5 ou une version plus récente et `psr/clock`, dont l'horloge donne l'heure au service.

Une application donne à `Spotlight` :

- un `Contract\TableStore` qui garde les tables dans sa base de données ;
- une `ClockInterface` PSR-20, comme la `NativeClock` de `symfony/clock` ;
- un `Contract\SpotlightObserver`, pour envoyer ses messages, ou rien.

Le service ne garde aucun état entre les appels : une seule instance sert donc chaque requête d'un *worker* de longue
durée.

`Store\InMemoryTableStore` garde les tables en mémoire, pour les tests.
