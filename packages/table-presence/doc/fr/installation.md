<!-- phil-dev source-sha256=c689b03b7efa20835a3e3ac258e757e32d70c1c7fbad80a9da799a2ef60b1936 -->
# Installation

```sh
composer require tilttek/table-presence
```

Le paquet exige PHP 8.5 ou une version plus récente et `psr/clock`, dont l'horloge donne l'heure au service.

Une application donne à `Presence` :

- un `Contract\PresenceStore` qui garde les tables dans sa base de données ;
- une `ClockInterface` PSR-20, comme la `NativeClock` de `symfony/clock` ;
- un `Contract\PresenceObserver`, pour envoyer ses messages, ou rien ;
- un `Contract\BlockList`, quand ses membres peuvent se bloquer entre eux, ou rien.

Le service ne garde aucun état entre les appels : une seule instance sert toutes les requêtes d'un *worker* de longue
durée.

Une application appelle aussi `Presence::sweep()` sur chaque table ouverte toutes les quelques secondes — depuis un
message planifié, par exemple — pour que la table apprenne qui est parti.

`Store\InMemoryPresenceStore` garde les tables en mémoire, pour les tests.
