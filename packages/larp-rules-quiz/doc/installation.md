# Installation

```sh
composer require tilttek/larp-rules-quiz
```

The package needs PHP 8.5 or later with `ext-mbstring`, which checks that an explanation is UTF-8 text. It depends on
`tilttek/quiz`, whose questions, answers and grades it uses; `psr/clock`, the clock that dates attempts and passes; and
`psr/event-dispatcher`, which carries the end of an attempt to the application.

## Wiring

`RulesQuizzes` takes four services and an optional fifth:

| Argument | What to give |
|---|---|
| `RulesQuizCatalogInterface` | The quizzes: an `InMemoryRulesQuizCatalog` built at warm-up from the configuration, or the application's own catalog. |
| `ProgressStoreInterface` | Where the progress of each participant lives: the application's database, or `InMemoryProgressStore` in tests. |
| `EventDispatcherInterface` | The PSR-14 dispatcher that receives `RulesQuizPassed` and `RulesQuizToRetake`. |
| `ClockInterface` | The PSR-20 clock; in tests, a clock that can be moved. |
| `Drawer` | Optional: a `Drawer` on another `Random\Randomizer`, for example a seeded one in tests. A secure randomizer by default. |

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

Every service is immutable and keeps nothing between calls, so one instance serves every request of a long-running
worker.
