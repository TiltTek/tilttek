# Exceptions

Every exception of the library implements `Exception\LarpTimelineExceptionInterface`: catch it to catch them all.

| Exception | Extends | Raised when |
|---|---|---|
| `InvalidLarpTimeline` | `InvalidArgumentException` | A world date, a bound, an entry, a link, an audience, a viewer, a reveal time, a timeline, a range or a stored form is out of its shape or its bounds, or the calendar does not hold a date. |
| `UnknownEntry` | `OutOfBoundsException` | A timeline is asked for an entry it does not hold. |

The refusals of `tilttek/fantasy-calendar` come back wrapped in `InvalidLarpTimeline`, with their cause kept as the
previous exception.

## Messages

| Message | Cause |
|---|---|
| `"spring" is not a world date: write 1420-03-15, 1420-03, 1420, 142X or 14XX, then ~, ? or % if needed.` | A text that is not a world date. |
| `The month 3 of the year 1421 of the calendar "reckoning" has no days.` | A month of the leap years, asked for in a common year. |
| `Entry "war" ends (1419) before it starts (1420-01).` | An end before every day of the start. |
| `The wall time 2027-03-14 02:30 does not exist in America/Toronto: the clocks skip it.` | A skipped wall time. |
| `"EST" is not a region of the time zone database: name one, as America/Toronto, or UTC.` | An abbreviation or an offset. |
| `entries[0].audience: "everyone", "team" or a list of keys.` | A stored form out of its shape, with its place. |
| `The timeline holds no entry "nope".` | An unknown identifier. |
