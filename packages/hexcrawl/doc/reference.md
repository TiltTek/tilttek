# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Relief\ReliefSettings` | The seed, size, layout, base altitude and octaves of a relief, kept with the map. |
| `Relief\Octave` | One scale of the relief: a wavelength in hexagons and an amplitude in metres. |
| `Relief\ReliefGenerator` | Draws the `HeightMap` of the settings, the same on every machine. |
| `Relief\HeightMap` | The altitude of every hexagon of a rectangular map. |
| `Relief\Shoreline` | The sea level of a height map, set by hand or by share of land, and its land. |
| `Relief\Belts` | The belts of vegetation of a height map, and their separate stretches. |
| `Relief\Facet` | The slope between three places of known altitude. |
| `River\River` | A river from its source down the steepest slope. |
| `River\RiverEnd` | Where a river stops: the sea, a basin, a flat or the side of the map. |
| `River\Crossings` | The river crossings of a route, prepared or not. |
| `River\Crossing` | One crossing: the hexagon, its index on the route, and whether it is prepared. |
| `Route\Route` | The hexagons a party walks through, each a neighbour of the one before. |
| `Route\Climb` | The metres a route climbs and descends. |
| `Route\Trace` | A path of the local map, and its simplified form for the regional map. |
| `Route\CostMap` | What walking into each hexagon of a map costs. |
| `Route\PathFinder` | Finds the cheapest path between two places. |
| `Route\Path` | A path found: its route and its cost. |
| `Route\Camp` | Where a party stops after a distance walked along its route. |
| `Island\Islands` | Lists the islands of a map at its sea level. |
| `Island\Island` | An island: its hexagons, where to write its name, its coast and its lakes. |
| `Island\Outline` | A closed line of sides: a coast or the shore of a lake. |
| `Island\CoastSide` | One side of a hexagon with water across it. |
| `Border\Border` | The border of a realm, from stone to stone. |
| `Border\BorderCrossing` | A place where a border crosses or touches itself. |
| `Border\Side` | Where a place lies from a border: inside, on it or outside. |
| `Border\Frontier` | Finds the realms whose borders pass through a place. |
| `Place\MapScale` | How the hexagons of a map stand, and what they measure. |
| `Place\Bearing` | Gives the direction of a place from a lookout. |
| `Place\Compass` | The eight winds of a hint. |
| `Place\Lighthouse` | A lighthouse, its sector and its reach. |
| `Place\Relays` | Gives each hamlet its nearest relay. |
| `Place\Spacing` | Spreads places over a map, no two nearer than a distance. |
| `Place\EncounterZones` | Groups tracks into zones, and lists those left alone. |
| `Place\EncounterZone` | One zone: its hexagons and its tracks. |
| `Limits` | The bounds of every value the library takes. |
| `Exception\HexcrawlExceptionInterface` | Every exception of the library. |
| `Exception\InvalidMap` | A value the library refuses. |
