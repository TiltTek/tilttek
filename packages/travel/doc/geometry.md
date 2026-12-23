# Maps, tides and drift

What a game master prepares around a journey: the stretch two groups share, the way to a spring off the trail, a voyage
over the edge of the map, the time a causeway leaves, a wreck carried by the currents. None of it is needed to plan
stages, and none of it takes a real latitude or longitude.

## Shared stretches

An `Itinerary` gives a route the places its legs join: one place more than it has legs, each a slug, never the same
twice in a row. `positions` holds the metres from the start to each place, and `reversed()` the way back.

```php
use Tilttek\Travel\Itinerary;
use Tilttek\Travel\Leg;
use Tilttek\Travel\Route;

$caravan = new Itinerary(
    ['village', 'ford', 'mill', 'pass'],
    Route::of(new Leg('road', 5_000), new Leg('forest', 7_000), new Leg('mountains', 9_000)),
);
$miners = new Itinerary(
    ['port', 'mill', 'ford', 'mine'],
    Route::of(new Leg('road', 3_000), new Leg('forest', 7_000), new Leg('hills', 4_000)),
);

$shared = $caravan->sharedWith($miners)[0];
// places: ford, mill; from 5 000 to 12 000 for the caravan, 3 000 to 10 000 for the miners; sameWay: false
```

`sharedWith()` lists the longest stretches both travel, in the same direction or not, in the order of the first
itinerary. A leg is shared when it joins the same places over the same terrain and the same metres: two roads between
the same towns are not one stretch. Itineraries that only cross at a place share nothing. A stretch an itinerary
travels several times is given each time.

A shared stretch does not say the groups meet: compare the fictional `startsAt` and `endsAt` of the stages that cover
these positions in each journey before preparing the encounter.

## A detour to a spring

A `MapPoint` is a spot on the flat map of an invented world: whole metres `east` and `north` of an origin the
application chooses, at most 40 000 000 on each side. A `Track` is a trail as it is drawn, 2 to 1 001 points joined by
straight lines.

```php
use Tilttek\Travel\Map\MapPoint;
use Tilttek\Travel\Map\Track;

$trail = Track::through(new MapPoint(0, 0), new MapPoint(3_000, 0), new MapPoint(10_000, 0));
$detour = $trail->detourTo(new MapPoint(4_000, 300));

$detour->position; // 4 000: leave the trail at kilometre 4
$detour->metres;   // 600: 300 metres there, 300 back
```

`detourTo()` finds the spot of the track nearest to the place, between two points as well as on one; the first one
reached wins a tie. `leavesAt` is that spot on the map, `away` the metres from it to the place, and `metres` what the
side trip adds, there and back by the same way; 0 for a place on the track. The way to the place is a straight line:
it suits open ground, not a ravine.

`route($terrain)` turns the track into a route with one leg for each line, so a position means the same on both. Each
line counts in whole metres.

## Over the edge of the map

On the world map of a round world, the east edge is the west edge. A `WrappedMap` takes the position of both, at most
40 000 000 metres apart.

```php
use Tilttek\Travel\Map\MapPoint;
use Tilttek\Travel\Map\WrappedMap;

$world = new WrappedMap(-180_000, 180_000);
$crossing = $world->crossing(new MapPoint(179_000, 0), new MapPoint(-179_000, 0));

$crossing->metres;     // 2 000
$crossing->strokes;    // from 179 000 to the east edge, then from the west edge to -179 000
$crossing->leg('sea'); // one leg: the edge of the paper is no port of call
```

`crossing()` takes the shortest straight way, over the edge when that is shorter; at equal distances, it stays on the
map. Its `strokes` are the one or two lines to draw, in the order they are travelled. `place()` shows a point off an
edge where it comes back by the other; the two edges are one place, shown on the west. The map stays flat: its
distances are not corrected for the curve of the world, and its north and south edges do not join.

## Tides

A `Causeway` is clear for some minutes before and after each low tide. Give it any low tide of the campaign, at its
fictional minute; the others follow at a fixed interval, 745 minutes by default, close to the tides of the Earth.

```php
use Tilttek\Travel\Sea\Causeway;

$causeway = new Causeway(lowTideAt: 14 * 60 + 30, opensBefore: 30, closesAfter: 30);
$visit = $causeway->visit(from: 14 * 60, out: 20);

$visit->lowTideAt;    // 14:30
$visit->leaveBy;      // 14:40, to be back at 15:00
$visit->minutesThere; // 20
```

`visit()` takes the minute the group is ready and the minutes to cross, as `Transport::movingMinutes()` gives them, with
the way back apart when it takes longer. It gives the first opening that leaves time to cross and come back: a group
that arrives too late waits for the next one, and `departsAt` says when it starts. It gives `null` when the causeway
never stays clear long enough. For a group that means to stay on the island until another tide, read `closesAt` alone.

The interval is a rule of the game, not a prediction: never use it for a real shore.

## A drifting wreck

A `Drift` carries a wreck from a point, watch after watch. Each `Current` has the heading it carries towards, in whole
degrees clockwise from north, its metres per hour, and its minutes.

```php
use Tilttek\Travel\Map\MapPoint;
use Tilttek\Travel\Sea\Current;
use Tilttek\Travel\Sea\Drift;

$wreck = new Drift(new MapPoint(0, 0), startsAt: 600, currents: [
    new Current(heading: 90, metresPerHour: 3_000, minutes: 120),
    new Current(heading: 0, metresPerHour: 2_000, minutes: 60),
]);

$wreck->marks();  // at 720, 6 000 metres east; at 780, 2 000 metres north of there
$wreck->at(750);  // where the group finds it, half an hour into the second watch
```

`marks()` gives a dated mark at the end of each watch, and `at()` the place of the wreck at any minute from `startsAt` to
`endsAt`. Beyond them no current is known, and the minute is refused. The rounding to the metre does not add up from
watch to watch. On a map whose edges join, pass each point to `WrappedMap::place()`.
