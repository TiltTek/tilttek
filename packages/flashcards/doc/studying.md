# Studying

`Study` runs a learner's study of a deck on the schedules of `phil/spaced-repetition`. It keeps nothing between two
calls and is safe in a long-running worker. It takes a `Scheduler`, with the learner's or the course's parameters — the
retention to aim for, the learning steps, trained weights —, or the default one.

## A session

`Study::session($deck, $schedules, $now, $reviewLimit = 200, $newLimit = 20)` gives the cards to show at `$now`:

1. the learning and relearning cards that are due, the earliest first;
2. the review cards that are due, the most likely forgotten first, up to `$reviewLimit`;
3. the new cards, in the deck's order, up to `$newLimit`.

`$schedules` are the learner's schedules of the deck's cards, `Card`s of `phil/spaced-repetition` under the cards'
identifiers. A card without a schedule is new, due at once. A schedule of a card the deck no longer holds is left out.
A card with two schedules is refused with `StudyRefused`, as are limits beyond 0 to `Study::MAX_LIMIT` (10 000) and more
than `Study::MAX_SCHEDULES` (100 000) schedules.

The `StudySession` holds the `StudyItem`s in order — each a `Flashcard` and its schedule, `isNew()` for a first sight —,
`first()`, and two counts for the page: `due`, the cards already seen and due now, and `unseen`, the cards never
reviewed, both within the limits or not. Missed days carry no penalty and there is no streak to lose: an overdue card
is reviewed when it comes.

## An answer

`Study::answer($item, $rating, $now, $durationMs)` gives a `ReviewOutcome`: the card's new schedule and the log of the
review, with how long the learner took when it is given. Both are the application's to keep.

`Study::waits($item, $now)` gives the wait in seconds each answer would give, keyed by the rating's value from Again (1)
to Easy (4): `[1 => 60, 2 => 330, 3 => 600, 4 => 604800]` for a new card under the default parameters.

`Study::item($deck, $id, $schedule, $now)` gives the item of one card outside a session, from its schedule or new; a
schedule of another card is refused with `StudyRefused`.

## Typed answers

`AnswerCheck::check($typed, $expected)` compares a typed answer with the back of a card, and `checkCard($card, $typed,
$locale)` with the back a reader of a locale sees. Both texts are reduced to their words — decomposed to their Unicode
compatibility form, their accents removed, case-folded, every run of what is neither a letter nor a digit made one
space —, then:

| Verdict | When | Answer offered |
|---|---|---|
| `Verdict::Exact` | The same words. | Good |
| `Verdict::Close` | The same numbers, in the same order, and letters that differ by at most a few edits. | Hard |
| `Verdict::Wrong` | Anything else, an empty answer or a text that is not UTF-8. | Again |

`AnswerCheck::slips()` gives the edits allowed by the length of the expected answer: none up to three characters, so
that `d6` is never close to `d8`; one for every six characters from four on; five at most. Answers beyond
`AnswerCheck::MAX_CHARS` (200) characters are only compared exactly, so a check costs at most 200 × 11 steps.
`Verdict::rating()` gives the answer to offer; the learner still chooses it.

## The schedules to keep

The application keeps, for each learner and card:

- the schedule, `Card`, in the columns or the JSON of `phil/spaced-repetition`, found by the learner and the card's
  identifier;
- the review logs, `ReviewLog`, to replay them under trained weights;
- optionally the card's fingerprint when the schedule was last saved, to see which cards changed since.

`Study::forget($schedules, $changed, $now)` gives the schedules of the changed cards back to new, their counts kept, for
the application to store again.
