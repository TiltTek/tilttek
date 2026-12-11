# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Play by the travel rules of your system | Build your own `TravelRules`, with your identifier, a version, your paces and hazards. |
| Change your rules | Publish them under a new version, and keep the old one to replay the journeys it planned. |
| Add terrains and transports | Name your terrains with your own slugs, and build a `Transport` with a cost for each terrain it crosses. |
| Name and describe hazards | Translate and describe each hazard by its identifier in the application. |
| Make hazards remember | Give the rules a `HazardTable`, whose cells name the hazards and lead from one stage to the next. |
| Store a journey | Keep the rules' identifier and version, the seed, the legs, the transport's identifier, the pace, the travellers, the departure, the starting fatigue and the starting cell; plan it again to read it back. |
| Move a calendar forward | Pass `Journey::days()`, or the fictional minutes, to the calendar of the campaign. |
| Plan the rest of a journey | `Planner::continueFrom()` after the last stage played, with the new pace or transport. |

The draw of each stage — `Xoshiro256**` seeded by the SHA-256 of the rules' identifier, their version, the seed and the
stage's number, joined by zero bytes, with the move of a hazard table after the roll of the chance — and the integer
cutting of the stages are part of the behaviour: a change of either would change the stages of a stored journey, and
would be told in the CHANGELOG.
