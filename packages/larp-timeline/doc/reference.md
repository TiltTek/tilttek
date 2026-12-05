# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `WorldDate` | A date of the world, from the day to the century, approximate or uncertain. |
| `Precision` | Day, month, year, decade, century. |
| `Span` | The days a world date covers. |
| `Bound` | The start or the end of an entry: known, unknown or open. |
| `BoundKind` | Known, unknown, open. |
| `Entry` | An event or a period, with its audience, its reveal time and its links. |
| `Link` | What an entry is tied to: a plot, a character, a page. |
| `Audience` | Who may read an entry: everyone, the team, some keys. |
| `AudienceKind` | Everyone, team, keys. |
| `Viewer` | Who reads: the team, or a player and their keys. |
| `RevealTime` | The real moment an entry is revealed, with the time zone of the event. |
| `Timeline` | The entries of a world, in its calendar. |
| `Status` | Where an entry stands on a day. |
| `Layout` | The entries of a window in the rows of a frieze. |
| `Placement` | One entry on the frieze: its row, its days, its edges. |
| `TimelineReader` | What a viewer reads now, the next reveal, what was revealed since. |
| `TimelineCodec` | The stored form of a timeline. |
| `Exception\LarpTimelineExceptionInterface` | Every exception of the library. |
| `Exception\InvalidLarpTimeline` | A value out of its shape or bounds, or a date the calendar does not hold. |
| `Exception\UnknownEntry` | An entry the timeline does not hold. |
