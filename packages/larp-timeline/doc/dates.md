# World dates

## Precision

A `WorldDate` is a date of the world as precisely as the organisers know it:

```php
WorldDate::day(1420, 3, 15);        // 1420-03-15
WorldDate::month(1420, 3);          // 1420-03
WorldDate::inYear(1420);            // 1420
WorldDate::decade(1425);            // 142X
WorldDate::century(1425);           // 14XX
WorldDate::fromString('142X~');     // a decade, approximate
```

A year lies within a million of year 0, a month from 1 to 100 and a day from 1 to 1 000, the bounds of
`tilttek/fantasy-calendar`. Year 0 exists, and years before it are negative.

`flagged($approximate, $uncertain)` marks a date approximate — around then —, uncertain — perhaps then —, or both.
`isExact()` is true for a day neither approximate nor uncertain; every other date is blurred.

## Text

The text follows the spirit of EDTF: the date, then `~` when approximate, `?` when uncertain, `%` when both.

| Text | Date |
|---|---|
| `1420-03-15` | A day; the month and the day take two digits at least. |
| `1420-03` | A month. |
| `1420`, `-1420`, `0` | A year; year 0 has no sign. |
| `142X` | The decade 1420 to 1429. |
| `-142X` | The decade -1429 to -1420. |
| `-0X` | The decade -9 to -1; year 0 belongs to `0X`. |
| `14XX`, `-14XX`, `-0XX` | The centuries 1400 to 1499, -1499 to -1400, -99 to -1. |
| `1420-03-15~`, `1420?`, `14XX%` | Approximate, uncertain, both. |

A decade or a century is named by its year nearest year 0. `toString()` writes the canonical text, which
`fromString()` reads back to the same date; leading zeros are read and not written again.

## The days a date covers

`range($calendar)` gives the `Span` of days a date covers in the calendar of the world: one day, the days of a month,
of a year, a decade or a century. A month without days in a common year — a festival of the leap years — is skipped at
the edges of a year; asked for alone, in a year where it has no days, it is refused. A decade or a century is cut at
the first and last years of the calendar. A date the calendar does not hold is refused with `InvalidLarpTimeline`, the
refusal of the calendar kept as its previous exception.

## Bounds

A `Bound` starts or ends an entry:

| Bound | Text | Meaning |
|---|---|---|
| `Bound::known($date)` | the date | It happened then. |
| `Bound::unknown()` | empty | It happened, but when is not known: a reign of 1412 whose end nobody recorded. |
| `Bound::open()` | `..` | There is none yet: a truce still in force, or a past without a start. |

An open end and an unknown end are kept apart in memory and in the stored form: dating the end of the reign later
changes only that entry.
