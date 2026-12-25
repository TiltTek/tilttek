# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/table-safety` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.6.0-alpha.

A store of the application follows its contract again (`doc/writing-a-store.md`): `FeedbackStore::eraseParticipant()`
and `purge()` leave a vacated place behind, `FeedbackStore::save()` and `ParticipationStore::save()` give each answer
its place, and `SignalStore::unacknowledged()` takes the signal to start after instead of an offset.

### Security

- Erasing a participant, or purging the oldest stars and wishes of a session, closed up the groups of the summary: the
  stars and wishes of the participant who waited for a group took the place left, and the difference between the two
  summaries showed whose they were. `Feedback::vacated()` now keeps the place, without the reference or the text, while
  the session holds another participant's.
- The summaries take the participants by a place the store gives them, `Feedback::$place`,
  `Participation::$agreementPlace` and `$pactPlace`, rather than by the moment of their first answer. Two answers of the
  same second, or a participant who answered the session zero long before their lines and veils, could swap one
  participant's answers for another's in a summary already shown, and tell whose they were.
- The pact counted as respondents the participants whose only answers were no longer taken by the questions, and could
  show the answers of fewer people than the threshold.
- `TableSafety::raise()` takes whom the participant was told their name would be shown to, `$namedTo`: a signal raised
  from a page that said it was anonymous stays so when the table has since chosen named signals.

### Added

- `Feedback::vacated()` and `isVacated()`; `SessionZero\Template::keep()` and `Question::keep()`, what a session zero
  still takes of the answers given before it changed.
- `SessionZero\Template::fingerprint()`, which tells one questionnaire from another.
- `SessionZero\Answers::asked()` and `toStored()`: an answer to a question the game master wrote is kept with its
  wording, and `TableSafety::export()` gives it, in `session_zero_questions`.

### Changed

- `TableSafety::unacknowledged()` takes the last alert of the page before and returns a `Signal\AlertPage`, its alerts
  and what to ask the next page after.
- `Participation::inOrderOfFirstAnswer()` gives way to `inOrderOfAgreement()` and `inOrderOfPact()`.
- The development requirements name `phil/bench`, which runs the benchmarks.

### Fixed

- A line, a veil or a level given to a theme the table no longer has was refused, so that saving any other answer lost
  it: `answerLinesAndVeils()` and `answerConsent()` take an answer the participant already had.
- A page of the alerts skipped some when others were seen meanwhile in another window.

## 0.5.0-alpha - 2026-12-18

An answer names its check-in, `SignalStore::lastCheckIn()` gives the check-in alone,
and `SignalStore` and `FeedbackStore` gain a method each.

### Security

- An answer to a check-in names the check-in its form showed, `Signal::$checkIn`: `TableSafety::raise()` takes its
  identifier last and refuses the answer with `StaleCheckIn` unless that check-in is still the table's last one, and
  the tally counts only the answers that name the last check-in. An answer from a screen left open while the game
  master asked again, or kept in the same second as the new check-in, no longer counts for the new one (audit T-57,
  T-87).
- `TableSafety::checkIn()` counts the answers where they are kept, through `SignalStore::countAnswers()`, and
  `TableSafety::lastCheckIn()` tells whether a check-in is open without reading its answers: showing a screen no longer
  reads every answer to the last check-in (audit T-15, T-20).
- `FeedbackStore::purge()` deletes the stars and wishes last given before a moment, so that an application bounds how
  long it keeps them (audit T-26).

### Added

- `TableSafety::lastCheckIn()`, `SignalStore::countAnswers()` and `FeedbackStore::purge()`, in the stores in memory
  too; `Signal::$checkIn`, given as `check_in` by `Signal::toArray()`; `CheckInTally::counted()`;
  `Exception\StaleCheckIn`.

### Changed

- `SignalStore::lastCheckIn()` returns the last check-in alone, or null, rather than the check-in followed by every
  answer after it.
- `TableSafety::raise()` refuses an answer that does not name the table's last check-in.

### Removed

- `CheckInTally::of()`: `CheckInTally::counted()` takes the check-in and the counts of the store.

## 0.4.0-alpha - 2026-12-16

`SignalStore` gains methods and an argument, `Feedback` a moment, and the summary of
the stars and wishes changes.

### Security

- `TableSafety::signals()` for a participant reads the last signals the whole table sees, filtered by
  `SignalStore::recent()` before its limit: discreet signals no longer push the table's out of a participant's screen,
  nor tell them by their absence that one was raised (audit T-70, T-71).
- An alert the game master has not seen yet is no longer lost behind a hundred later signals:
  `TableSafety::unacknowledged()` lists them, oldest first, by pages of `TableSafety::UNACKNOWLEDGED_PAGE`, and
  `TableSafety::countUnacknowledged()` counts them (audit T-38).
- The summary of a session's stars and wishes takes the participants in the order of their first ones, kept when they
  change them: a change no longer lets the stars and wishes of a participant still waiting for their group into the
  summary. A participant who takes theirs back keeps their place empty and hides their group until they answer again,
  rather than letting the next participant's answers take it (audit T-40).

### Added

- `SignalKind::isAlert()` and `SignalKind::alerts()`: every signal but the check-in and the answer that all is good.
- `SignalStore::unacknowledged()` and `SignalStore::countUnacknowledged()`, in `InMemorySignalStore` too.
- `Feedback::$firstGivenAt`, an optional argument of its constructor, and `Feedback::inOrderOfFirstAnswer()`.
- `FeedbackSummary::inPlaces()`: the summary of the participants' places, a full group held only while none of its
  participants took theirs back.

### Changed

- `SignalStore::recent()` takes an audience, whose signals alone it reads; a store written for 0.3 adds the argument.
- `TableSafety::giveFeedback()` keeps the moment of the participant's first stars and wishes, and keeps nothing for
  empty ones from a participant who gave none before.
- `TableSafety::feedback()` builds its summary with `FeedbackSummary::inPlaces()`.
- `TableSafety::export()` gives each feedback's `first_given_at`.

## 0.3.0-alpha - 2026-11-15

What the pact and the agreement show to people changes.

### Changed

- `SessionZero\Pact` holds answers only in whole groups of a threshold of participants, 3 by default, taken in the
  order they were given: under the threshold every tally is at 0, every list of texts is empty, `respondents` is 0 and
  `hasEnoughAnswers()` is false; past it, the answers of a group that is not full wait for the group to fill.
  `Pact::of()` takes the threshold; a threshold under 1 is an `InvalidAnswer`.
- `TableAgreement::$respondents` counts the answers of the summary shown to people, in whole groups of the same
  threshold, rather than every participant who answered. `lines()`, `veils()`, `boundary()`, `consent()`,
  `checklist()`, `themesAt()` and `preferences()` still apply every answer, under the threshold too, so that a line or
  a veil protects the table from the first answer. `TableAgreement::of()` takes the threshold.
- `TableSafety` takes the threshold of the agreement and the pact as `answersThreshold`, and gives them the table's
  participations in the order of their first answer, so that a new participant waits for their group and a
  participant who changes their answers keeps their place.
- `TableSafety::export()` gives each participation's `first_answered_at`.
- `FeedbackSummary::DEFAULT_THRESHOLD` and `FeedbackSummary::assertThreshold()` are those of `RespondentThreshold`.

### Added

- `AgreementSummary`: the agreement shown to people, from `TableAgreement::shown()`.
- `TableAgreement::$threshold`, `TableAgreement::shown()` and `TableAgreement::hasEnoughAnswers()`.
- `Pact::$threshold` and `Pact::hasEnoughAnswers()`.
- `RespondentThreshold`: the default threshold of 3, its check and the count of whole groups.
- `Participation::$firstAnsweredAt`: the moment of the participant's first answer at the table, kept when they change
  their answers, and `Participation::inOrderOfFirstAnswer()`. The constructor takes it last; when it is not given, it
  is that of `$updatedAt`. A `ParticipationStore` keeps it and gives it back.
- The documentation of the threshold of the agreement and the pact, with what protects the table from every answer
  and what the threshold does not hide.

## 0.2.0-alpha - 2026-11-14

### Changed

- `SignalStore` gains `lastCheckIn()`: the table's last check-in followed by every answer raised after it, with no
  limit. `TableSafety::checkIn()` counts through it, so that a check-in followed by more than 100 signals is still
  counted; a store written for 0.1 implements it. `recent()` and its limit of 100 remain for the screens.
- `FeedbackSummary` holds answers only in whole groups of a threshold of participants, 3 by default, taken in the order
  they were given: under the threshold it holds nothing, `respondents` is 0 and `hasEnoughAnswers()` is false; past it,
  the answers of a group that is not full wait for the group to fill. `FeedbackSummary::of()` takes the threshold, and
  `TableSafety` takes it as `feedbackThreshold`; a threshold under 1 is an `InvalidAnswer`.

### Added

- `FeedbackSummary::$threshold`, `FeedbackSummary::hasEnoughAnswers()`, `FeedbackSummary::assertThreshold()` and
  `FeedbackSummary::DEFAULT_THRESHOLD`.
- The privacy documentation of the summary of stars and wishes: the threshold and what it does not hide.

## 0.1.0-alpha - 2026-11-13

### Added

- `LinesAndVeils` and `ConsentChecklist`: a participant's lines and veils and green, yellow and red levels by theme,
  on the themes of `phil/content-warnings`, immutable and bounded, stored as arrays, and the warning preferences they
  stand for.
- `TableThemes`: the themes of a catalogue and those a table adds, with their labels.
- `TableAgreement`: the strictest boundary and level of each theme of a table, without saying who gave them, and the
  warning preferences of the table.
- Session zero: `Question` of three kinds, `Template` with a game master's own questions, the four built-in
  `Templates` — one-shot, campaign, convention, online —, `Answers` and the anonymous `Pact`.
- Signals: `SignalKind` for the X-card, Script Change, the open door and check-ins, `Audience`, `Signal`, anonymous by
  default and seen by the table or the game master alone, and `CheckInTally`.
- `StarsAndWishes`, `Feedback` and the anonymous `FeedbackSummary` of a session.
- `TableSettings` and `SafetyTool`, with the people each tool is credited to.
- The contracts `TableStore`, `ParticipationStore`, `SignalStore`, `FeedbackStore` and `SignalObserver`, and the
  memory stores.
- `TableSafety`: the service of the tools, with a participant's export and erasure.
- The exceptions `TableSafetyException`, `InvalidAnswer`, `ToolNotEnabled` and `NotGameMaster`.
- The documentation in `doc/`, one file per topic, with the credits of the tools, their sources and the licences of
  their texts, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
