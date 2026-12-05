# tilttek/larp-rules-quiz

**Make sure every player knows the rules before their first LARP game: a quiz drawn from a bank of questions, the
explanation of each rule right after the answer, mandatory safety questions and unlimited retakes.**

tilttek/larp-rules-quiz is a plain PHP library on `tilttek/quiz`. The organizers of a live-action game write a bank of
questions on their rules; each participant takes an attempt drawn from it before the game, reads why each answer is
right or wrong, and takes the quiz again until they pass. The check-in desk reads one thing: passed on the current
edition of the rules, or not yet.

- **A bank, drawn at each attempt**: up to 500 questions on topics; an attempt draws up to 100 of them, one question
  per topic while the bank allows it, in a random order, from a secure randomizer.
- **The rules not known yet come first**: the draw asks the topics the participant last missed, then those never met,
  then those already known.
- **Learn as you go**: each answer shows at once whether it was right, the explanation of the rule and the section of
  the rules to read.
- **Mandatory questions**: a safety call or a stop word is asked at every attempt and must be answered right to pass,
  whatever the count of right answers.
- **Unlimited retakes, no score to show**: no points, no badge, no ranking; the count of right answers is for the
  participant and the organizers, the clearance tells passed or not.
- **An edition of the rules**: a pass counts for the version of the rules it was taken on; a new edition asks everyone
  to pass again.
- **Written in configuration**: a bank reads from plain values — YAML, JSON, PHP arrays — with every key checked, and
  its reader is fuzzed.
- **Little kept, worker-safe**: the progress keeps whether each answer was right, never the answer itself; immutable
  values, a stateless service, and a store saved over the version it came from.

## Status

| Part | State |
|---|---|
| `RuleQuestion`, `RulesQuiz` and its plain-value form | Implemented and tested, fuzzed |
| `Drawer`, `Memory`, `TopicState` | Implemented and tested |
| `Attempt`, `Result`, `Outcome`, `Feedback` | Implemented and tested |
| `Progress`, `Pass`, `Clearance` and their stored form | Implemented and tested |
| `RulesQuizzes`: begin, answer, result, clearance, erasure | Implemented and tested |
| Events `RulesQuizPassed` and `RulesQuizToRetake` | Implemented and tested |
| Stores in memory and their contracts | Implemented and tested |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements, installing and wiring. |
| [Writing a quiz](doc/writing-a-quiz.md) | Questions, topics, explanations, mandatory questions, the draw, the pass mark, the configuration. |
| [Taking the quiz](doc/taking-the-quiz.md) | Attempts, feedback, results, retakes, the clearance a check-in desk reads, new editions of the rules. |
| [Storing](doc/storing.md) | The store contracts, the stored form, versions and concurrent answers, erasure. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and what is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests, the fuzz target and the benchmark. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/larp-rules-quiz
```

```php
use Tilttek\LarpRulesQuiz\RulesQuizzes;
use Tilttek\LarpRulesQuiz\Store\InMemoryProgressStore;
use Tilttek\LarpRulesQuiz\Store\InMemoryRulesQuizCatalog;
use Tilttek\Quiz\Answer\ChoiceAnswer;

$catalog = InMemoryRulesQuizCatalog::fromArray([
    'summer-camp' => [
        'rules_version' => '2027',
        'draw' => 2,
        'pass_mark' => 2,
        'questions' => [
            'stop-word' => [
                'topic' => 'safety', 'prompt' => 'What stops the game at once?',
                'choices' => ['cut' => 'Saying "cut"', 'pause' => 'Raising a hand'], 'correct' => 'cut',
                'explanation' => 'Anyone may say "cut": the game stops around them.', 'section' => 'safety.calls',
                'mandatory' => true,
            ],
            'night-fight' => [
                'topic' => 'combat', 'prompt' => 'Fighting is allowed after dark.', 'truth' => false,
                'explanation' => 'No fighting after dark, for safety.', 'section' => 'combat.night',
            ],
        ],
    ],
]);

$quizzes = new RulesQuizzes($catalog, new InMemoryProgressStore(), $dispatcher, $clock);
$quizzes->begin('summer-camp', 'member:44');                    // the questions drawn
$question = $quizzes->current('summer-camp', 'member:44');      // the RuleQuestion to show
$feedback = $quizzes->answer('summer-camp', 'member:44', ChoiceAnswer::of('cut'));
$feedback->right;                                               // true
$feedback->explanation();                                       // why, right after the answer
$quizzes->clearance('summer-camp', 'member:44')->isCleared();   // what the check-in desk reads
```

## Requirements

PHP 8.5 or later with `ext-mbstring`; `tilttek/quiz` for the questions and their grading, `psr/clock` and
`psr/event-dispatcher`.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
