# Exceptions

Every exception of the library implements `Exception\TravelExceptionInterface`: catch it to catch them all.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidTravel` | An identifier or a terrain is not a slug of 64 bytes at most; a version is not one to three numbers joined by dots; a number is out of its bounds; a route has no leg or more than 1 000; the rules leave a pace out, give a rule for something else, hold a hazard twice or more than 200; an itinerary does not have one place more than its route has legs; a track, a map, a tide or a drift is out of its shape, or a drift is asked a minute it does not cover; a crossing joins a place to itself; a journey takes more than 1 000 stages; `continueFrom()` is given a stage the journey does not have or its last; a stage is played after the last or before the stage before it. Extends `InvalidArgumentException`. | `The travellers of a journey is 1 to 1000, not 0.` |
| `Exception\ImpassableTerrain` | A route crosses a terrain the transport does not list, or `costOf()` is asked one. Extends `DomainException`. | `The transport "wagon" cannot cross the terrain "swamp".` |
