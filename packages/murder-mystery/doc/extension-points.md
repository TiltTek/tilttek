# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Store the mysteries and the parties | Implement `Contract\MysteryStoreInterface`; the service checks every rule before it writes, and `saveParty()` refuses a party that does not follow the revision kept. |
| Add riddles to the evening | Pass tilttek/puzzle-builder `Puzzle` objects to `Mystery`, and run `Mystery::$scenario` with puzzle-builder's `PuzzleEngine`; the identifier `accusation` is the finale's. |
| Run the accusation through puzzle-builder | Open the `accusation` puzzle of the scenario as the host, and pass it the guess of `Accusation::guess()`. |
| Hand out roles otherwise | Call `cast()` with the roles chosen by any other means; `suggest()` writes nothing. |
