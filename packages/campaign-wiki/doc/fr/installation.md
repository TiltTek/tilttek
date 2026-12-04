<!-- phil-dev source-sha256=b1cceeb261e479211ec52969e8d75a638e0c7c4b7d93f5717e4161335b6065b3 -->
<!-- phil-dev source-sha256=0 -->
# Installation

```sh
composer require tilttek/campaign-wiki
```

Le paquet exige PHP 8.5 ou une version plus récente, avec les extensions `intl` et `mbstring`, et
`tilttek/player-knowledge`.

Une application donne à `Wiki` :

- un `Contract\WikiStoreInterface` qui garde les pages et leurs apparitions dans sa base de données ;
- le service `Knowledge` de `tilttek/player-knowledge`, auquel le wiki demande si un secret est un de la campagne avant
  de cacher un bloc, une page ou une apparition derrière lui ;
- un `Contract\WikiObserverInterface`, pour envoyer ses messages, ou rien.

Le service ne garde aucun état entre les appels : une seule instance sert donc chaque requête d'un *worker* de longue
durée. Un lecteur est un `KnowledgeSnapshot` de `tilttek/player-knowledge` : il est lu au début d'une requête, passé à
chaque appel qui lit le wiki, et abandonné avec la requête, jamais gardé dans un service.

`Store\InMemoryWikiStore` garde les pages et leurs apparitions en mémoire, pour les tests.
