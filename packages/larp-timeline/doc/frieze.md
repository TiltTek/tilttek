# The frieze

`Layout::of($timeline, $from, $to)` lays out the entries that may cover a day of the window in rows, for a frieze in
plain HTML and CSS:

```php
$layout = Layout::of($timeline, $calendar->day(1400, 1, 1), $calendar->day(1499, 12, 30));

foreach ($layout->placements as $placement) {
    // $placement->row, $placement->first, $placement->last, and the flags of its edges
}
```

Each entry takes the lowest row free on its first day, so that two entries of one row never share a day, and the
layout uses as few rows as the busiest day needs. Two heaps — the rows busy by their last day, the rows free — keep it
to O(n log n). `rows` is the number of rows used.

A `Placement` gives the days of the entry within the window, and four flags:

| Flag | True when |
|---|---|
| `continuesBefore` | The entry may start before the window: its start is earlier, open or unknown. |
| `continuesAfter` | The entry may end after the window: its end is later, open or unknown. |
| `blurredStart` | The start is approximate, uncertain, coarser than a day, or unknown. |
| `blurredEnd` | The end is approximate, uncertain, coarser than a day, or unknown. |

A template draws a cut edge for the first two and a faded one for the last two; it says a blurred edge otherwise than by
colour alone, in words or a pattern.
