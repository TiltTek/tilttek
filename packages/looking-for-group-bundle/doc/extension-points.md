# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Keep the details and the messages elsewhere | Set `store: service` and register three services: `TableDetailsStore` and `ApplicationMessages` of `Tilttek\LookingForGroup\Contract`, and `Domain\Contract\RecordLedger`, who wrote what: its `add()` refuses an identifier already taken in one step, such as an `INSERT` under a unique key. |
| Write a listing and its details together in those stores | Register a service `Domain\Contract\UnitOfWork`; without one, each is written on its own. |
| Choose the systems a post may name | Register the service `Tilttek\RpgSystems\Systems` with the application's systems, or a subset of them. |
| Ask tables for a safety tool | Set `safety_tool_policy`. |
| Check participation, blocks and ages | Configure `phil/matchmaking-bundle`: the bundle calls its `Matchmaking` and changes none of its rules. |
| Notify an applicant of the answer | Listen to the events of `phil/matchmaking-bundle`, `PartnersIntroduced` and `ResponseDeclined`. |
| Show a post | Read each `Domain\TableMatch` of the `Domain\TableMatches` a search returns: the listing without author nor exact place, its details and the shared minutes. |

The service `Tilttek\LookingForGroupBundle\Application\LookingForGroup` is public, for the controllers of the
application. The names under `Domain` are those of `Tilttek\LookingForGroupBundle`.
