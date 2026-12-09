# The running order

## Drawing it

```php
use Tilttek\CosplayContest\RunningOrder;

$order = RunningOrder::draw($registrations, 'spring-2027', breakSeconds: 300);
$order = RunningOrder::draw($registrations, 'spring-2027', ['group', 'master']); // the beginners go on another day
```

- Only registered entries go on stage, division by division, each division in one block; the divisions come in the
  order given, the contest's by default, and a division left out goes on stage another time.
- Within a division, the entries go in the order of the SHA-256 hash of the seed, a NUL byte and the entry's
  identifier, in hexadecimal. The same seed and entries always give the same order, so the organisers can publish
  the seed and anyone can draw the order again.
- The seed is one line of 1 to 200 characters; the break between two divisions is 0 to 3 600 seconds.

## The slots

```php
foreach ($order->slots() as $slot) {
    // $slot->position (from 1), $slot->entry, $slot->startsAt and $slot->endsAt(), in seconds from the start of the show
}

$order->slotOf('e-17');
$order->seconds();   // from the first entry on stage to the last one off
$order->ids();       // the identifiers, in order
```

Each entry has the seconds it asked on stage. The contest's changeover separates two entries; between two divisions,
the break is added to it.

## Changing it

```php
$order = $order->moveTo('e-17', 3);   // within the block of its division
$order = $order->scratch('e-22');     // an entry that does not show up
```

The order is immutable: both give a new one. `moveTo()` refuses a position outside the block of the entry's division;
the entries after a scratched one move up and start earlier. `RunningOrder::of()` rebuilds an order from its
identifiers, as a stored form keeps it, and refuses an entry not registered, named twice, or a division split in two
blocks.
