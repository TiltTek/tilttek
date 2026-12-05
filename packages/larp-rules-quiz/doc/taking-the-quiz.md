# Taking the quiz

`RulesQuizzes` runs the quiz for each participant. A participant is any identifier the application gives — a member, a
registration, a character sheet — and the library reads nothing else of them.

## An attempt

```php
$attempt = $quizzes->begin('summer-camp', 'member:44');
$question = $quizzes->current('summer-camp', 'member:44');     // the RuleQuestion to show
$feedback = $quizzes->answer('summer-camp', 'member:44', $answer);
```

`begin()` draws the questions and returns the `Attempt`: its number, the version of the rules, the questions in the
order they are asked. `current()` gives the question to answer now, or null when no attempt is under way. `answer()`
grades the answer on the server with the question of `tilttek/quiz` and moves to the next question.

Beginning a new attempt while one is under way drops the unfinished one: it counts for nothing, but the topics already
answered stay in the participant's memory.

## Feedback

The `Feedback` of each answer holds:

| Field | Role |
|---|---|
| `question` | The `RuleQuestion` answered. |
| `right` | Whether the answer was right in full. |
| `explanation()`, `section()` | The rule explained, and where to read it. |
| `next` | The identifier of the next question, or null after the last. |
| `result` | The `Result` once the answer finishes the attempt, else null; `isLast()` says it. |

The feedback does not name the right choice: the explanation does, in the words the organizers chose.

## Result and retakes

The last answer finishes the attempt. Its `Result` tells the `Outcome` — `Passed`, or `Retake` — the count of right
answers, the number asked, the pass mark, the questions missed in the order asked, and the mandatory ones among them.
`lastResult()` reads it again later.

The end of an attempt dispatches `RulesQuizPassed` or `RulesQuizToRetake`. Both name the quiz, the participant, the
version of the rules and the attempt number, never the count of right answers.

Retakes are unlimited: `begin()` draws a new attempt, asking first the topics missed in the last one. A participant
who passed may take the quiz again to practise; a later attempt that fails does not take their pass away.

The count of right answers is for the participant and the organizers. The library gives no points, no badge and no
ranking for this quiz: it is a condition of safety, not a game.

## The clearance

```php
$clearance = $quizzes->clearance('summer-camp', 'member:44');
$clearance->isCleared();      // passed on the current version of the rules
$clearance->passedAt;         // when, or null
```

A check-in desk reads the `Clearance`: the quiz, the participant, the current version of the rules, and when the
participant passed on that version. It tells nothing more.

## A new edition of the rules

Changing `rules_version` asks every participant to pass again: a pass counts for the version it was taken on, and the
clearance reads the quiz's current version. An attempt begun on older rules is refused at its next question with
`RulesQuizRefused`, as is an attempt whose current question left the bank; the participant begins a new one.

## Concurrent requests

Each call reads the progress once and saves it once, over the version it read. When two requests of one participant
cross — two tabs, a retried answer — the second save raises `RulesQuizConflict`, and nothing is counted twice. The
application reads the current question again and shows it.
