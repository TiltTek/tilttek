# Privacy

When `phil/privacy-bundle` is installed and the readings are kept in the database, `ReadingPrivacy` takes part in its
access and erasure requests, under the module `tilttek_reading_quests`. The data subject is a reader under the kind of
`privacy.member_kind`: subject 44 is `member:44` by default.

## The export

```json
{
    "readings": [
        {"book": "core-rules", "reading": 1, "block": "chapter-3", "offset": 120, "furthest_percent": 42,
         "updated_at": "2026-12-01T20:15:03.250+00:00", "completed_at": null, "unit": "pages", "total": 320}
    ],
    "goals": [
        {"year": 2026, "target": 12, "unit": null}
    ]
}
```

Every reading of every book, by book then number, and every goal, by year. A reader with neither exports nothing. The
quote that anchors a position is text of the book, not of the reader: it is left out.

`unit` and `total` say what the whole book counted when the reading started; both are null for a reading not started.

## The erasure

The readings and the goals are deleted; the report says so of `tilttek_reading_progress` and `tilttek_reading_goal`.
An erasure sent again finds nothing more and reports the same.

The activities a reader's positions gave are the journal's: `tilttek/activity-bundle` exports and erases them with its
own module. The books are the catalogue's and hold nothing of a reader.

The erasure of the journal forgets the idempotency keys too. An old reading position still waiting in a queue, or kept
offline by a client, would be recorded as new. Before erasing, cancel what waits for the member; and check that the
member still exists before calling `ReadingTracker::record()`.

With `store: memory`, the module is not registered: nothing outlives the container.
