# The timeline

## Entries

An `Entry` is an event, on one world date, or a period between two bounds, at least one of them dated:

```php
$battle = Entry::event('battle', 'The battle of the ford', WorldDate::fromString('1420-03-15'));
$truce = Entry::period('truce', 'The truce of the passes', Bound::fromString('1420-03-15'), Bound::open());
$reign = Entry::period('reign', 'The reign of Aldric', Bound::fromString('1412'), Bound::unknown());
```

An identifier is 1 to 64 ASCII letters, digits, `.`, `_` or `-`, from a letter or a digit; an identifier made of
digits is handled like any other. A title is 1 to 200 characters, not blank. An entry is immutable: `withTitle()`,
`withBounds()`, `withStart()`, `withEnd()`, `withAudience()`, `withRevealAt()` and `withLinks()` give a new one.

## Links

`withLinks(new Link('plot', 'passes'), new Link('character', '42'))` ties an entry to up to 50 plots, characters or
pages, each once; the kinds and identifiers are those of the application. `Link::fromString('plot:passes')` reads the
text `toString()` writes.

## The timeline

```php
$timeline = Timeline::of($calendar, $battle, $truce, $reign);
$timeline = $timeline->with($reign->withEnd(Bound::fromString('1424')));   // in place
```

`Timeline::of()` builds a timeline of up to 10 000 entries at once, and checks each one against the calendar: a date
the calendar does not hold is refused, and so is an end before every day of the start. An end within a blurred start
is accepted: a war of `142X` may end on `1420-01-01`. `with()` replaces the entry of the same identifier in its place,
or adds it last; `without()`, `get()` and `has()` remove, read and test an identifier.

| Method | Gives |
|---|---|
| `entries()` | Every entry in the order of the world: by start, an open start first, an unknown start at its end; then by end; then as added. |
| `entriesAsAdded()` | Every entry as added. |
| `span($id)` | The days from the first day of the start to the last day of the end; an open or unknown bound takes the days of the other. |
| `statusOn($id, $day)` | Where the entry stands on a day. |
| `between($from, $to)` | The entries that may cover a day of the range, in the order of the world; an open or unknown bound reaches as far as it may. |
| `involving($link)` | The entries linked to a plot, a character or a page. |
| `seenBy($viewer, $at)` | The entries a viewer reads at that moment. |

## Statuses

| Status | On that day |
|---|---|
| `NotStarted` | Before every day of the start. |
| `MaybeStarted` | Within a blurred start: approximate, uncertain, or covering more than a day. |
| `Ongoing` | After the start, before the end or on an exact end, or with an open end. |
| `MaybeEnded` | Within a blurred end. |
| `Ended` | After every day of the end. |
| `StartUnknown` | Before the end of an entry whose start is unknown. |
| `EndUnknown` | After the start of an entry whose end is unknown. |
