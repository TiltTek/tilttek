# Storing

`Contract\JobStoreInterface` keeps one `Job` per key:

| Method | Does |
|---|---|
| `find($key)` | The craft under the key, or null. |
| `save($job)` | Stores the craft over the version it came from, one less than its own; a new craft is at version 1. Throws `JobConflict` when the stored version is another one. |
| `running($holder)` | The crafts of a holder still under way, the earliest ready first. |

A database store compares the version in its `UPDATE … WHERE version = ?` and inserts version 1 under a unique key.
An index on the holder and the state serves `running()`.

## The stored form

`Job::toArray()` writes every value: the key, the holder as `kind:identifier`, the recipe, the repetitions, the state
(`running`, `finished`, `interrupted`), the items consumed, used, returned and produced, the dates `started_at`,
`ready_at` and `ended_at` in RFC 3339 with microseconds, the evolution and the version. `Job::fromArray()` reads it
back and refuses any other key, type or date that does not read back to the same text.

## What is kept, and where

The job store keeps the crafts; the inventory keeps the items and its own crafts under `<key>/craft`, `<key>/start`
and `<key>/finish`. Neither keeps a player's name: the holder is a reference the application resolves. Forgetting a holder
means forgetting their crafts in both.
