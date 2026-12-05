# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Keep the crafts | Implement `Contract\JobStoreInterface` on the application's database, saving over the version, with `Job::toArray()` and `fromArray()`. |
| Keep the items | Implement `Tilttek\Crafting\Contract\Inventory` on the stock of the game or the characters' bags; it applies each craft at once or not at all. |
| Protect items | Give `LarpRecipeBook::fromArray()` a `ConsumptionPolicy` of `tilttek/crafting`. |
| Read the skills | Build `Skills` from the character sheet the application keeps. |
| React to a craft | Listen to `CraftStarted`, `CraftFinished` and `CraftInterrupted` on the PSR-14 dispatcher: show a countdown, tell the staff. |
| Print the cards | Render each `ItemCard` in the application's own template. |
| Check the cards | Call `CardSigner::check()` behind the application's rate limiter. |

## What the library does not do

It shows nothing and prints nothing: the application renders the plans, the countdowns and the cards. It does not
count game time apart from the clock it is given: a game paused at night gives a clock that stops. It keeps no
player's name, sends no message and calls no service. It does not draw random results: a recipe always gives what it
declares.
