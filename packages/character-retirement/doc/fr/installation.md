<!-- phil-dev source-sha256=7ff872f4b3a0b8b5468f0c4875d6b2857b1d89a6c30eaa23758b2d14bf74c48d -->
# Installation

```sh
composer require tilttek/character-retirement
```

Le paquet exige PHP 8.5 ou une version plus récente, et `tilttek/character-sheet` 0.1.

Une application donne à `CharacterEndings` :

- un `Contract\EndingStoreInterface` qui garde les fins dans sa base de données ;
- le service `CharacterSheets` de `tilttek/character-sheet`, qui lit et calcule les fiches ;
- un `Contract\EndingObserverInterface`, pour envoyer ses messages, ou rien.

Le service ne garde aucun état entre les appels : une seule instance sert donc chaque requête d'un *worker* à longue
durée de vie.

Les appels qui datent une fin ou un retour prennent le moment sous la forme d'un `DateTimeImmutable` : l'application le
lit de son horloge, ou prend la date que la table donne.

`Store\InMemoryEndingStore` garde les fins en mémoire, pour les tests.
