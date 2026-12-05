<!-- phil-dev source-sha256=05214ecde9a639090efd66e4ec2547b47288000da466b322448cdf71b75d1314 -->
# Installation

```sh
composer require tilttek/conditions
```

Le paquet exige PHP 8.5 ou une version plus récente et `psr/clock`, dont l'horloge donne l'heure au service.

Une application donne à `Conditions` :

- un `Contract\ConditionStore` qui garde les conditions de chaque personnage dans sa base de données ;
- le `ConditionCatalogue` de son système de jeu, construit une fois depuis les données de son système ;
- une `ClockInterface` PSR-20, comme la `NativeClock` de `symfony/clock` ;
- un `Contract\ConditionObserver`, pour envoyer ses messages, ou rien ;
- un `Effect\EffectCalculator` avec l'arrondi de son système, ou celui par défaut, qui arrondit vers le bas.

Le service, le catalogue et le calculateur ne gardent aucun état entre les appels : une seule instance de chacun sert
toutes les requêtes d'un worker de longue durée.

`Store\InMemoryConditionStore` garde les conditions en mémoire, pour les tests.

Pour compter les conditions sur les fiches de personnage de `tilttek/character-sheet`, que le paquet ne fait que
suggérer, installez-le aussi et employez `CharacterSheet\SheetConditions`, comme le montre la
[page sur les fiches de personnage](character-sheet.md).
