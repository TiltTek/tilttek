# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/larp-rules-quiz` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.1-alpha.

### Security

- Requires `tilttek/quiz` 0.2.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.0-alpha - 2026-12-08

### Added

- `RuleQuestion`: a question of `tilttek/quiz` with the topic it tests, the explanation of the rule (1 to 2 000 bytes
  of UTF-8 text), an optional section of the rules, and whether it is mandatory; an answer is right only when it is
  right in full.
- `RulesQuiz`: a bank of 1 to 500 questions, 1 to 100 drawn per attempt, a pass mark of 1 to the number drawn, no more
  mandatory questions than drawn, and the version of the rules it tests; `fromArray()` reads it from plain values,
  every key and type checked, the errors of `tilttek/quiz` wrapped.
- `Drawer`: every mandatory question, then the topics last missed, never met, then known, at random within each group
  and one question per topic while the bank allows it, asked in a random order, from a secure randomizer by default.
- `Memory` and `TopicState`: each topic met and whether its last answer was right, at most 500 topics, the oldest
  forgotten first, with their stored form.
- `Attempt`, `Result` and `Outcome`: the questions drawn, whether each answer was right (never the answer itself), the
  pass mark and mandatory questions copied at the start; passed on enough right answers with every mandatory one.
- `Feedback`: right or not, the explanation and section of the rule, the next question, and the result after the last
  answer.
- `Progress`, `Pass` and `Clearance`: one immutable, versioned progress per participant and quiz, with its stored
  form checked on reading; a pass counts for the version of the rules it was taken on.
- `RulesQuizzes`: begin an attempt (an unfinished one is dropped), the current question, answer, the last result, the
  clearance for a check-in desk, and erasure; unlimited retakes; an attempt begun on older rules is refused.
- `Event\RulesQuizPassed` and `Event\RulesQuizToRetake`, naming identifiers only.
- `Contract\RulesQuizCatalogInterface`, `Contract\ProgressStoreInterface`, `Store\InMemoryRulesQuizCatalog` (also
  from plain values) and `Store\InMemoryProgressStore`, saving over the version.
- `Exception\RulesQuizExceptionInterface`, `InvalidRulesQuiz`, `RulesQuizRefused` and `RulesQuizConflict`.
- The fuzz target `rules-quiz` and the benchmark of a draw, an answer and a stored progress read back.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
