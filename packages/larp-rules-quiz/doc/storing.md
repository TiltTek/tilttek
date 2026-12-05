# Storing

## The progress

The library keeps one `Progress` per participant and quiz:

| Field | Role |
|---|---|
| `quiz`, `participant` | Whose progress, in which quiz. |
| `memory` | Each topic met, with whether the last answer on it was right. |
| `attempt` | The attempt under way, or the last one finished; `open()` gives only one under way. |
| `attempts` | How many attempts were begun, the number of the last one. |
| `pass` | The latest `Pass`: the version of the rules, the attempt, when it finished. |
| `version` | Starts at 1 with the first attempt and grows by one at each change. |

A `Progress` is immutable: `begin()` and `answer()` give a new one, one version later. The attempt keeps whether each
answer was right, never the answer itself, and copies the pass mark and the mandatory questions of the quiz when it
begins, so that its result does not change if the quiz does.

## The store contract

`ProgressStoreInterface` has three methods:

| Method | Does |
|---|---|
| `find($quiz, $participant)` | The stored progress, or null. |
| `save($progress)` | Stores the progress over the version it came from, one less than its own; raises `RulesQuizConflict` when the stored version is another one. A progress at version 1 is saved when nothing is stored. |
| `eraseParticipant($participant)` | Forgets the participant in every quiz, and tells how many progresses went. |

With a database, `save()` is one statement that compares the version, so that two requests cannot both win:

```sql
UPDATE rules_quiz_progress SET data = :data, version = :version
 WHERE quiz = :quiz AND participant = :participant AND version = :version - 1
```

and an `INSERT` for version 1, whose unique key on `(quiz, participant)` refuses a second one. No row changed, or a
duplicate key, is a `RulesQuizConflict`.

## The stored form

`Progress::toArray()` gives plain values — strings, integers, booleans, lists — that fit a JSON column, and
`Progress::fromArray()` reads them back, checking every value: a stored form changed by hand or by another program
raises `InvalidRulesQuiz` rather than giving a progress out of shape. Times are written in RFC 3339 with milliseconds.
`Attempt` and `Memory` have the same pair.

`InMemoryProgressStore` keeps the progresses in memory, for tests and for a process that keeps nothing.

## Erasing a participant

`RulesQuizzes::erase()` asks the store to forget the participant in every quiz: their memory, attempts and pass. The
events dispatched before name identifiers only; whatever the application recorded from them is its own to erase.
