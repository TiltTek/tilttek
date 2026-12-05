# Reference

Every public type of the package, with its role.

## Writing a quiz

| Type | Role |
|---|---|
| `RuleQuestion` | A question of `tilttek/quiz` with its topic, the explanation of the rule, its section and whether it is mandatory. |
| `RulesQuiz` | A bank of up to 500 questions, the number an attempt draws, the pass mark and the version of the rules; read from plain values by `fromArray()`. |
| `Drawer` | Draws the questions of an attempt: mandatory, then missed, never met and known topics, one per topic while the bank allows it. |
| `Memory` | The topics a participant met, each with the outcome of its last answer. |
| `TopicState` | `Missed` or `Known`. |

## Taking the quiz

| Type | Role |
|---|---|
| `RulesQuizzes` | Begins attempts, takes answers, gives the last result and the clearance, erases a participant. |
| `Attempt` | The questions drawn for one attempt, in order, and whether each answer was right. |
| `Feedback` | What follows an answer: right or not, the explanation, the next question, the result after the last. |
| `Result` | The outcome of a finished attempt, the count of right answers, the questions missed. |
| `Outcome` | `Passed` or `Retake`. |
| `Clearance` | Whether a participant passed on the current version of the rules, and when. |

## Storing

| Type | Role |
|---|---|
| `Progress` | What the library keeps of a participant in a quiz, immutable and versioned, with its stored form. |
| `Pass` | The latest pass: the version of the rules, the attempt, when. |
| `Contract\ProgressStoreInterface` | Finds, saves over the version and erases the progresses. |
| `Contract\RulesQuizCatalogInterface` | Finds a quiz by its identifier. |
| `Store\InMemoryProgressStore` | The progresses in memory. |
| `Store\InMemoryRulesQuizCatalog` | The quizzes in memory, from objects or plain values. |

## Events

| Type | Role |
|---|---|
| `Event\RulesQuizPassed` | A participant passed: the quiz, the participant, the version of the rules, the attempt. |
| `Event\RulesQuizToRetake` | A participant finished an attempt without passing, with the same identifiers. |

## Exceptions

| Type | Role |
|---|---|
| `Exception\RulesQuizExceptionInterface` | Every exception of the library. |
| `Exception\InvalidRulesQuiz` | A value out of its shape or its bounds. |
| `Exception\RulesQuizRefused` | A move the participant's state does not allow. |
| `Exception\RulesQuizConflict` | Another request saved the progress first. |
