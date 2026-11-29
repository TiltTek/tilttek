<!-- phil-dev source-sha256=6f13b9025968c2fb9f980a2c6ef373fb681bc43e7247a1ab465c0c33fdc6bb27 -->
# Installation

```sh
composer require tilttek/player-knowledge
```

Le paquet exige PHP 8.5 ou une version plus récente, et rien d'autre.

Une application donne à `Knowledge` :

- un `Contract\KnowledgeStoreInterface` qui garde les secrets et leurs révélations dans sa base de données ;
- un `Contract\KnowledgeObserverInterface`, pour envoyer ses messages, ou rien.

Le service ne garde aucun état entre les appels : une seule instance sert donc toutes les requêtes d'un *worker* de
longue durée. Un `KnowledgeSnapshot` appartient à une page : il est lu au début d'une requête et abandonné avec elle,
jamais gardé dans un service.

Les appels qui datent une révélation reçoivent le moment sous forme de `DateTimeImmutable` : l'application le lit de son
horloge.

`Store\InMemoryKnowledgeStore` garde les secrets et les révélations en mémoire, pour les tests.
