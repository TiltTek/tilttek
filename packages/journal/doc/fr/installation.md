<!-- phil-dev source-sha256=6311540219bb611c296dfdeddfc7e6c17f862f1b5f477d01cf3eeedf431e0df3 -->
# Installation

```sh
composer require tilttek/journal
```

Le paquet exige PHP 8.5 ou une version plus récente, avec l'extension `mbstring`, et `tilttek/player-knowledge`.

Une application donne à `Journal` :

- un `Contract\JournalStoreInterface` qui conserve les entrées dans sa base de données ;
- le service `Knowledge` de `tilttek/player-knowledge`, auquel le journal demande si un secret est de la campagne avant
  de cacher un bloc derrière lui ;
- un `Contract\PageDirectoryInterface` qui dit à quelle page du monde de la campagne mène un nom, ou rien, et chaque
  mention se lit comme du texte simple ;
- un `Contract\SessionEventSourceInterface` qui donne ce qui s'est passé dans une séance, ou rien, et `assemble()` est
  refusé ;
- un `Contract\JournalObserverInterface`, pour envoyer ses messages, ou rien.

Le service ne garde aucun état entre les appels : une seule instance sert donc toutes les requêtes d'un *worker* de
longue durée. Un lecteur est un `Reader` : une personne et un `KnowledgeSnapshot` de `tilttek/player-knowledge`, lu au
début d'une requête, passé à chaque appel qui lit le journal, et abandonné avec la requête, jamais conservé dans un
service.

Un journal qui n'est pas celui d'une campagne — un jeu en solo, les jeux de société d'une table — se lit quand même par
un instantané : celui de `Knowledge::snapshot()` pour l'identifiant du journal, qui ne contient aucun secret tant que
l'application n'en enregistre pas.

`Store\InMemoryJournalStore` conserve les entrées en mémoire, pour les tests.
