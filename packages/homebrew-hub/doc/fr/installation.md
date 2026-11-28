<!-- phil-dev source-sha256=93bb288f81f5c70a783c4a364722511ced61ff2f1d4766984909fcb0f24d8fa3 -->
# Installation

```sh
composer require tilttek/homebrew-hub
```

Le paquet exige PHP 8.5 ou une version plus récente, `psr/clock`, dont l'horloge donne l'heure aux services, et
`tilttek/table-rules`, qui garde les règles des tables qui adoptent une création maison.

Une application donne à `HomebrewHub` :

- un `Contract\HomebrewStore` qui garde les créations maison dans sa base de données et les cherche ;
- une `ClockInterface` PSR-20, comme la `NativeClock` de `symfony/clock` ;
- un `Contract\HomebrewObserver`, pour envoyer ses messages, ou rien.

Elle donne à `Adoption` le même `HomebrewStore`, et :

- un `Contract\SubscriptionStore` qui garde les créations maison que suit chaque table ;
- le service `TableRules` de `tilttek/table-rules`, câblé au dépôt de livres de règles de l'application ;
- la même horloge ;
- un `Contract\Transactions` qui exécute les écritures d'une adoption dans une seule transaction de base de données —
  `Store\NoTransactions` les exécute telles quelles, pour les tests ;
- un observateur, ou rien.

Les services ne gardent aucun état entre les appels : une seule instance de chacun sert donc toutes les requêtes d'un
*worker* de longue durée.

`Store\InMemoryHomebrewStore` et `Store\InMemorySubscriptionStore` les gardent en mémoire, pour les tests.
