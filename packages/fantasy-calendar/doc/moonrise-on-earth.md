# Moonrise on Earth

A `Moon` of an imagined world has phases, by the day. A campaign set on Earth may need the hour the real moon rises: the
door of a ruin opens at the first moonrise after the party arrives. `Earth\MoonHorizon` gives it for a place:

```php
use Tilttek\FantasyCalendar\Earth\MoonHorizon;
use Tilttek\FantasyCalendar\Earth\MoonPresence;
use Tilttek\FantasyCalendar\Earth\Place;

$moon = new MoonHorizon(new Place(latitude: 78.22, longitude: 15.65));      // Longyearbyen
$arrival = new DateTimeImmutable('2026-12-22 12:00', new DateTimeZone('Arctic/Longyearbyen'));

$moon->isUp($arrival);                                    // true
$moon->day($arrival)->presence;                           // MoonPresence::AlwaysUp
$moon->nextRise($arrival);                                // 2026-12-28 20:37, six days later
```

- `nextRise($after)` is the first rise after the moment, whether it comes that evening, after midnight or, near the
  poles, weeks later; midnight changes nothing. A moon already up has to set first: when the scene should start at once
  in that case, ask `isUp()` before.
- `isUp($moment)` says whether the moon is above the horizon.
- `day($moment)` gives the civil day of the moment, from midnight to midnight, for a page that shows the day: its first
  `rise`, its first `set`, and its `presence`.

| `MoonPresence` | The day |
|---|---|
| `CrossesHorizon` | The moon rises, sets or does both. |
| `AlwaysUp` | Above the horizon all day: show "already above the horizon" rather than an empty hour. |
| `AlwaysDown` | Below the horizon all day. |

The moon rises some fifty minutes later each day: about once a month, a day has a set and no rise, or a rise and no
set, and one of the two is null even far from the poles. On most days with both, the set may come before the rise.

Every moment given back is in the time zone of the moment asked. A day is that of this time zone, 23 or 25 hours long
when the clocks change.

## What it is worth

The moon is placed by the low-precision formulae of the Astronomical Almanac, without any file or network. A rise is
good to a few minutes at middle latitudes, and to more near the poles, where the moon grazes the horizon; it is for a
story, not for navigation. The horizon is flat and at sea level, with the usual refraction of the air: a mountain, a
forest or clouds are the game master's to tell.

The years go from 1000 to 2999, in the Gregorian calendar and universal time; another year is refused with
`OutOfRange`, as is a place off the Earth. The precision drops far from the present, since the Earth's rotation slows
down irregularly: around the year 1000, count half an hour.
