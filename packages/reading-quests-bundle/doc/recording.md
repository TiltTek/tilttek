# Recording reading

`Tilttek\ReadingQuestsBundle\Application\ReadingTracker` records where a reader is in a book. The application calls it
when the reader's place arrives — a controller that receives the block and the offset, a message handler for positions
sent offline.

```php
$update = $tracker->record('member:44', $document, new Position('chapter-3', 120));

$update->gained;                    // the pages or minutes newly counted
$update->update->progress;          // the progress now stored
$update->appended;                  // the entries of the activity journal
```

## What one call does

1. The reader is checked: a resource reference such as `member:44`, of at most 128 bytes.
2. The latest reading of the book by the reader is read, or the first one when the reader never opened it.
3. `ReadingRecorder` records the position on that progress, at the clock's time, with the completion percent of the
   configuration, and records its activities in the journal of `tilttek/activity-bundle`: `book.started`, `book.read`
   with the pages or minutes gained, `book.finished`.
4. The reading is stored at its new progress, at the version it was read at, with the total it started with: a page
   count corrected or a speed changed while the book is being read changes nothing before the next reading.
5. `ReadingStarted` and `ReadingCompleted` are dispatched ([Events](events.md)).

A document the shelf does not hold throws `UnknownBook`, a block the document does not hold `InvalidPosition`, before
anything is recorded.

## The time

The time of a position is the clock's — the `clock` service of FrameworkBundle —, never one the browser sends: a reader
cannot date their reading in the past to fill a year's goal.

## Writers at once

Two tabs, or a retried request, may send positions of the same reading at once. The journal is written first: its
activities carry idempotency keys of the reader, the book, the reading and the amount reached, so the same step counts
once. The reading is then written where it is still at the version it was read at; the second writer meets
`ReadingConflict` and stores nothing. The application catches it and records the position again, or tells the reader
to reload: nothing is counted twice either way.

The journal and the reading are written in one transaction, `ReadingRepository::atomically()`: a writer refused by
`ReadingConflict` leaves no activity in the journal either, so a step the stored reading never took is never credited.
The journal is in the transaction when `tilttek_activity.connection` names the same connection as
`tilttek_reading_quests.connection`, as both do by default; the container does not compile with two connections, where
an activity of a refused writer would stay. A journal the application wires itself, on something else than a DBAL
connection, is its own to undo. With `store: memory`, for tests, nothing is undone.

```php
try {
    $tracker->record($reader, $document, $position);
} catch (ReadingConflict) {
    $tracker->record($reader, $document, $position);
}
```

## Reading a book again

Once a book is finished, `readAgain($reader, $book)` starts its next reading, not started, under the next number: its
positions count again, a second `book.finished` included. A reader reads one book at most 1 000 times. A book not
finished, or never opened, throws `InvalidReadingQuest`.

`current($reader, $book)` gives the latest reading — its number, its progress, its version —, the first one not started
when the reader never opened the book: what a page shows to resume reading with `Progress::resume()`.

## Quests

The quest steps of `tilttek/reading-quests` read the activities the tracker records: `ReadingSteps::start()`,
`finish()` and `read()` select books by their facts. The quests themselves are kept by `tilttek/quests-bundle`.
