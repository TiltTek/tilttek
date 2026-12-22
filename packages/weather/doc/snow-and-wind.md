# Snow and wind

Two computations on readings the application keeps — by hand, or from its own weather —, apart from the forecasts. They
draw nothing at random and keep nothing.

## The snow between two shelters

A party camps between the shelter by the lake, 2 km away with 10 cm of snow, and the one at the pass, 4 km away with
40 cm:

```php
use Tilttek\Weather\Snow\SnowEstimate;
use Tilttek\Weather\Snow\SnowReading;

$snow = SnowEstimate::between([
    new SnowReading('lake', depth: 10, distance: 2),
    new SnowReading('pass', depth: 40, distance: 4),
]);

$snow->depth;         // 20.0
$snow->isMeasured();  // false
```

Each reading counts in inverse proportion to its distance: the lake, twice as near, counts twice as much. The second
argument is the exponent of the distance, 1 by default, up to 10: with 2, the lake counts four times as much, and the
estimate is 16 cm. The estimate always stays between the lowest and the highest reading; it knows nothing of the
relief between them.

On a shelter — a distance of 0 —, the depth is that of its reading, whatever the others say, and `measuredAt` names the
place, so that a page shows a reading as a reading and an estimate as an estimate. Two readings of the same spot that
disagree are refused rather than averaged: the application chooses, the latest for example.

Depths are in centimetres, from 0 to 10 000. Distances are in the unit of the map — kilometres, hexes, days of walk —,
the same for every reading, and the application measures them. An estimate takes 1 to 1000 readings.

## The prevailing wind

A direction is an angle on a circle: the plain mean of 350° and 10° is 180°, the south, when the wind came from the
north all day. `PrevailingWind` adds the winds as arrows instead, each as long as its watch:

```php
use Tilttek\Weather\Wind\PrevailingWind;
use Tilttek\Weather\Wind\WindReading;

$day = PrevailingWind::of([
    new WindReading(from: 350, duration: 4),
    new WindReading(from: 10, duration: 4),
]);

$day->from;         // 0.0
$day->point();      // CompassPoint::North
$day->steadiness;   // 0.98
```

A direction is where the wind comes from, in degrees clockwise from the north, 0 to 360. The duration is in the unit the
application counts in, above 0; without one, every watch counts the same.

`steadiness` goes from 0 to 1, the same wind all day. A wind from the east for as long as a wind from the west leaves
nothing: `from` and `point()` are null, and the page shows that no direction prevailed, with the watches still in
`readings`. Close to 0, a direction exists but says little: an application may show none under a steadiness of its
own choosing.

A summary takes 1 to 10 000 readings. The strength of the wind is not part of it.
