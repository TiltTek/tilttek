# tilttek/larp-timeline

**Date a LARP world's events to the day or only the century, tell an open end from an unknown one, and reveal each
entry to its players at a set time.**

tilttek/larp-timeline is a plain PHP library on `tilttek/fantasy-calendar`. It holds the history of a LARP world — its
wars, reigns and truces, the events of the game — dated in the invented calendar of the world, with the precision the
organisers know, and shows each player what their faction, guild or character has learned, from a real moment on.

- **Dates as precise as what is known**: a day, a month, a year, a decade or a century, perhaps approximate, perhaps
  uncertain, written in the spirit of EDTF — `1420-03-15`, `142X~`, `14XX?`. The days a date covers are read in the
  calendar of the world, its leap months included, and the reader is fuzzed.
- **Open and unknown bounds kept apart**: a truce begun in 1420 and still in force has an open end; a reign of 1412
  whose end is not known has an unknown end. Dating that end later changes only that entry, and the stored form keeps
  the difference.
- **Seven statuses on a day**: not started, perhaps started, ongoing, perhaps ended, ended, start unknown, end unknown.
- **The order of the world, ranges, plots and characters**: entries listed in the order of the world, found by a range
  of days or by a link to a plot or a character.
- **Audiences and real reveal times**: everyone, the team, or the keys of a faction, a guild, a character; a reveal set
  as a wall time in the time zone of the event, a skipped hour refused, an hour seen twice taken as the first.
- **A frieze in rows**: the entries of a window laid out in the lowest free row, their cut and blurred edges flagged,
  for a frieze in plain HTML and CSS.
- **A checked stored form**: versioned, every key checked, the place of each refusal named; fuzzed.
- **Worker-safe**: immutable values, stateless services, no messages.

## Status

| Part | State |
|---|---|
| `WorldDate`, `Precision`, `Span`: dates of the world and the days they cover | Implemented and tested, fuzzed |
| `Bound`, `BoundKind`: known, unknown and open bounds | Implemented and tested |
| `Entry`, `Link`: events and periods, linked to plots and characters | Implemented and tested |
| `Audience`, `Viewer`, `RevealTime`: who reads an entry, and from when | Implemented and tested |
| `Timeline`, `Status`: order of the world, statuses, ranges, links, what a viewer reads | Implemented and tested |
| `Layout`, `Placement`: rows of a frieze | Implemented and tested |
| `TimelineReader`: the reveals by a clock | Implemented and tested |
| `TimelineCodec`: the stored form | Implemented and tested, fuzzed |
| The bundle: store, Twig frieze, scheduled reveals | Planned, in `larp-timeline-bundle` |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements, installing and wiring. |
| [World dates](doc/dates.md) | Precisions, approximate and uncertain dates, their text, the days they cover, bounds. |
| [The timeline](doc/timeline.md) | Entries, links, the order of the world, statuses, ranges. |
| [Reveals](doc/reveals.md) | Audiences, viewers, reveal times and their time zone, the reader. |
| [The frieze](doc/frieze.md) | Rows, cut edges and blurred edges. |
| [The stored form](doc/storage.md) | The plain values a timeline is kept in, and how they are checked. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and what is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests, the fuzz targets and the benchmark. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/larp-timeline
```

```php
use Tilttek\LarpTimeline\Audience;
use Tilttek\LarpTimeline\Bound;
use Tilttek\LarpTimeline\Entry;
use Tilttek\LarpTimeline\RevealTime;
use Tilttek\LarpTimeline\Timeline;
use Tilttek\LarpTimeline\Viewer;
use Tilttek\LarpTimeline\WorldDate;

$timeline = Timeline::of(
    $calendar,                                                    // a Calendar of tilttek/fantasy-calendar
    Entry::period('truce', 'The truce of the passes', Bound::fromString('1420-03-15'), Bound::open()),
    Entry::period('reign', 'The reign of Aldric', Bound::fromString('1412'), Bound::unknown()),
    Entry::event('pact', 'The secret pact', WorldDate::fromString('142X~'))
        ->withAudience(Audience::keys('faction:north'))
        ->withRevealAt(RevealTime::at('2027-07-17 21:00', 'America/Toronto')),
);

$timeline->statusOn('truce', $calendar->day(1424, 1, 1));         // Status::Ongoing
$timeline->statusOn('reign', $calendar->day(1424, 1, 1));         // Status::EndUnknown
$timeline->seenBy(Viewer::player('faction:north'), $now);         // the pact, once 21:00 has struck
```

## Requirements

PHP 8.5 or later with `ext-mbstring`; `tilttek/fantasy-calendar` for the calendar of the world and `psr/clock`.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
