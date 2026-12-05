# Donations

The campaign asks the players for items — six red ribbons for a banner, forty candles for a ritual — and grants
character points for each unit received. The application keeps the needs and the pledges; `DonationDrive` reads them,
returns the new ones and grants the points.

## Needs and pledges

```php
$need = new Need('ribbons', 'Red ribbons for the banner', 6, 2);     // 6 units, 2 points each, default currency
$pledge = new Pledge('p-81f2', 'ribbons', $character, 4, 1, false, $clock->now());   // one bag of four
```

- A need asks for 1 to 10 000 units and grants 0 to 1 000 000 points per unit, in a currency of `tilttek/points`, the
  default one when it names none. `close()` stops accepting pledges; the items already accepted are still received.
- A pledge offers 1 to 1 000 lots of 1 to 10 000 units, in whole lots only, or divisible when any number of units may
  be taken. It is offered, then accepted for some units, then received; before it is received, the player may withdraw
  it and the staff decline it.
- Identifiers are 1 to 64 lower-case letters, digits, `_`, `.` or `-`, without a colon.
- `toArray()` and `fromArray()` write and read both; the moment a pledge was offered is RFC 3339, read back to the same
  text, and the reader of the pledge is fuzzed.

## Exact matches

`LotMatcher::match($quantity, ...$pledges)` finds the pledges that make a quantity exactly, taking whole lots from each,
or any number of units from a divisible one. Six ribbons from a bag of four and two bags of three are the two bags of
three; with one bag of three withdrawn, six cannot be made, even though seven are offered.

Among the exact counts, it takes from the fewest pledges, then as much as it can from the oldest pledge, then from the
next oldest; pledges of the same moment are ordered by identifier. It reads 200 pledges and 10 000 units at most: the
largest match costs a fraction of a second and a few megabytes.

## The drive

```php
$status = $drive->status($need, $pledges);          // promised, received, remaining, isOpen(), suggestion
$accepted = $drive->acceptSuggested($need, $pledges);  // the pledges of the suggestion, accepted
$pledge = $drive->accept($need, $pledges, $pledge);    // as many units as fit, or the units given
$receipt = $drive->receive($need, $pledge);            // received, points granted once
```

- `status()` counts the units of the accepted and received pledges; while the need is open, its suggestion matches
  what remains among the first 200 offered pledges, oldest first.
- `accept()` takes the units given, or as many as fit in what remains — whole lots unless the pledge is divisible —,
  and refuses a closed or filled need, a pledge no longer offered, or units that do not fit.
- `receive()` grants the donor the units times the points per unit through `Points::grant()`, from the source
  `larp-economy.donations`, under the key `larp-economy.donation:<need>:<pledge>`. Replayed on the accepted or the
  received pledge after a cut, it grants nothing again: the receipt says so with `new` false.
- `PledgeAccepted` is dispatched for each pledge accepted; `DonationReceived` for each call of `receive()`, at least
  once: a replayed call dispatches it again while the points stay granted once.
