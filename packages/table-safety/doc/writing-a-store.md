# Writing a store

`TableSafety` keeps its data through four contracts, under `Tilttek\TableSafety\Contract`. The library ships a memory
store of each, for tests; `tilttek/table-safety-bundle` ships a Doctrine DBAL store of each.

| Contract | Keeps | Memory store |
|---|---|---|
| `TableStore` | each table's `TableSettings` | `InMemoryTableStore` |
| `ParticipationStore` | each participant's `Participation` at each table | `InMemoryParticipationStore` |
| `SignalStore` | the `Signal`s of each table | `InMemorySignalStore` |
| `FeedbackStore` | each participant's `Feedback` of each session | `InMemoryFeedbackStore` |

What every implementation does:

- `save()` replaces the record of the same table and participant — and session, for feedback.
- A `ParticipationStore` keeps `Participation::$firstAnsweredAt` and `$updatedAt` as they were given and gives both
  back.
- It gives each participation its place in the two summaries shown to people, `$agreementPlace` and `$pactPlace`: the
  one after the table's last when the participation starts to answer it — `answersAgreement()`, `answersPact()` —, the
  same one as long as it does, null once it no longer does.
- It keeps the session zero as `Answers::toStored()` gives it, with the wording of the questions the game master wrote,
  and reads it back with `Answers::fromArray()`.
- `ofTable()` and `ofSession()` list the records in an order that does not tell who answered first, such as the order
  of the participants' references.
- A `FeedbackStore` keeps `Feedback::$firstGivenAt` and `$givenAt` as they were given and gives both back, and gives
  each feedback its `$place` in the session: the one after the last, vacated ones counted, then the same one for as long
  as it is kept. The summary takes the participants in that order.
- Two answers that arrive together never share a place: an SQL store holds a unique index on it, and writes the second
  one again.
- `SignalStore::recent()` lists the signals in the order they were raised, the last ones within the limit, or those
  raised strictly after a moment; two signals of the same second keep their order. Given an audience, it leaves out
  the signals of the other one before the limit, in its query, so that they never push one of the audience's out.
- `SignalStore::unacknowledged()` lists the table's alerts — the kinds of `SignalKind::alerts()` — not seen yet, oldest
  first, within a limit, after the signal it is given — seen or not — or from the first when the table has no such
  signal; `countUnacknowledged()` counts them all.
- `SignalStore::lastCheckIn()` gives the table's last check-in alone, or null for a table without one; two check-ins of
  the same second keep their order. `countAnswers()` counts the table's answers that name a check-in,
  `Signal::$checkIn`, by kind, in the store — an SQL store with `GROUP BY` — without reading them.
- A `FeedbackStore` takes out in `purge()` the feedback last given before a moment, and in `eraseParticipant()` a
  participant's, and returns how many. It keeps `Feedback::vacated()` in the place of each while the session holds
  feedback that is not vacated, so that the groups of the summary never close up; it deletes the session otherwise. A
  place already vacated is not taken out again.
- `SignalStore::acknowledge()` marks a signal once and returns it, or null.
- `eraseParticipant()` and `forgetParticipant()` return how many records they changed, and change nothing the second
  time.
- An anonymous signal is stored without an author.

The library's tests hold these behaviours in `tests/Unit/Store/StoresTestCase.php`: a store that passes them passes
`TableSafety`'s.
