<!-- phil-dev source-sha256=2543e08fdb25066f9ecec909753839195cc07f5cd7893d54afa81d852d48b831 -->
# Installation

```sh
composer require tilttek/larp-rules-quiz
```

Le paquet exige PHP 8.5 ou une version plus récente avec `ext-mbstring`, qui vérifie qu'une explication est un texte
UTF-8. Il dépend de `tilttek/quiz`, dont il emploie les questions, les réponses et les notes ; de `psr/clock`, l'horloge
qui date les essais et les réussites ; et de `psr/event-dispatcher`, qui transmet la fin d'un essai à l'application.

## Câblage

`RulesQuizzes` prend quatre services et un cinquième facultatif :

| Argument | Ce qu'il faut donner |
|---|---|
| `RulesQuizCatalogInterface` | Les questionnaires : un `InMemoryRulesQuizCatalog` construit au démarrage à partir de la configuration, ou le catalogue propre à l'application. |
| `ProgressStoreInterface` | L'endroit où vit la progression de chaque participant : la base de données de l'application, ou `InMemoryProgressStore` dans les tests. |
| `EventDispatcherInterface` | Le répartiteur PSR-14 qui reçoit `RulesQuizPassed` et `RulesQuizToRetake`. |
| `ClockInterface` | L'horloge PSR-20 ; dans les tests, une horloge qu'on peut déplacer. |
| `Drawer` | Facultatif : un `Drawer` bâti sur un autre `Random\Randomizer`, par exemple initialisé par un germe dans les tests. Un générateur aléatoire sécurisé par défaut. |

```php
use Tilttek\LarpRulesQuiz\RulesQuizzes;
use Tilttek\LarpRulesQuiz\Store\InMemoryRulesQuizCatalog;

$quizzes = new RulesQuizzes(
    InMemoryRulesQuizCatalog::fromArray($configuration['rules_quizzes']),
    $progressStore,
    $dispatcher,
    $clock,
);
```

Chaque service est immuable et ne garde rien entre deux appels : une seule instance sert toutes les requêtes d'un
worker à exécution longue.
