# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Keep the quizzes | Implement `Contract\RulesQuizCatalogInterface` on the application's own source, or build an `InMemoryRulesQuizCatalog` at warm-up from the configuration. |
| Keep the progress | Implement `Contract\ProgressStoreInterface` on the application's database, saving over the version, with `Progress::toArray()` and `fromArray()`. |
| Ask another kind of question | Give `RuleQuestion` any `Tilttek\Quiz\Contract\Question`: the typed and numeric questions of `tilttek/quiz`, or one of the application's own. |
| Replay a draw | Give `RulesQuizzes` a `Drawer` on a `Random\Randomizer` with a seeded engine. |
| React to a pass | Listen to `Event\RulesQuizPassed` on the PSR-14 dispatcher: open the registration, tell the organizers. |
| React to a retake | Listen to `Event\RulesQuizToRetake`: offer the rules to read, remind the participant before the game. |
| Let a check-in desk decide | Read `RulesQuizzes::clearance()`: passed on the current version of the rules, or not yet. |
| Link a section of the rules | Turn `RuleQuestion::$section` into a link to the application's rules page. |

## What the library does not do

It shows nothing: the application renders the questions, the feedback and the result. It gives no points, no badge
and no ranking for a rules quiz, and its events name no count of right answers. It sends no message and calls no
service. It keeps no answer, only whether each was right. It does not time the questions: a rules quiz is read at the
participant's pace.
