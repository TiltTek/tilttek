# The readings in the database

The repositories work on a Doctrine DBAL connection, in tables that `ReadingTables` describes for each platform and the
schema listener adds to the schema the ORM generates.

## The tables

`tilttek_reading_progress` holds one row per reading:

| Column | Holds |
|---|---|
| `reader`, `book`, `reading` | The reader's resource reference, the book's identifier, the reading number from 1: the primary key. |
| `progress` | The progress in the form `Progress::toString()` writes, at most 1 024 bytes. |
| `version` | The version the reading is kept at, 1 once first kept. |
| `unit`, `total` | What the whole book counted when the reading started; null for a reading not started. |

Both came with 0.3.0-alpha. Generate the migration with `doctrine:migrations:diff` and run it before the new code: the
columns are nullable, and a reading already in progress takes the measure of the day at its next position, then keeps
it.

Upgrade before you correct page counts or change the measure: a reading begun before 0.3.0-alpha has no total, and takes
that of its next position. Corrected in between, its amounts add up to neither the old total nor the new one.

The latest reading of a book is read on the primary key, the highest number first; every reading of a reader too.

`tilttek_reading_goal` holds one row per reader and year, `member` and `year` its primary key, with the `target` and the
`unit`, null for a goal of books.

`tilttek_reading_book`, with the shelf in the database only, holds one row per book: its `id`, its `pages`, null when it
has none, and its `facts` as a JSON object.

On MySQL and MariaDB, the identifiers compare byte by byte, as they do in PHP.

`utf8mb4_bin` ignores the spaces that end a text: the lengths are compared too, so that of two identifiers that differ
by these spaces only, neither reads, replaces nor erases what is the other's. A reading or a goal whose key another
reader so took is refused with `InvalidReadingQuest`.

## Writers at once

A new reading, at version 0, is inserted; a second one of the same number meets the primary key. A known one is updated
where it is still at its version, compared in the `UPDATE` itself. A writer that finds another version, a reading
taken, a deadlock or a lock held too long writes nothing and throws `ReadingConflict`.

A goal or a book is replaced in place: an `UPDATE`, and an `INSERT` when no row matched. A driver that counts the rows
it changed rather than those it matched, or a row inserted by another request in between, makes the `INSERT` meet the
primary key; the row is then updated.

## The shelf in the database

`DbalBookShelf` is public with `shelf.source: doctrine`, for the pages that edit the catalogue:

```php
$shelf->save(new Book('core-rules', 320, ['system' => 'dnd5e']));
$shelf->remove('core-rules');
```

Each book read is checked again as `Book` checks it: a row whose facts are not a JSON object of one level, or break the
rules of the facts, throws `InvalidReadingQuest` rather than count a book out of shape.

## What a position costs

On SQLite in memory, with 10 000 readings of other readers and a book of 2 000 blocks, a position recorded — the reading
read, its activities recorded in a journal in memory, the reading written — takes about 35 µs. The library's own
benchmark gives the step alone at about 9 µs.

The repositories keep nothing between two calls: one instance serves every request of a worker.

## Beyond the contracts

Four methods serve the privacy module, and an application may call them too: `DbalReadingRepository::readingsOf()` and
`eraseReader()`, `DbalGoalRepository::goalsOf()` and `eraseMember()`.
