# Reference

| Type | Kind | Role |
|---|---|---|
| `LootEntry` | `final readonly class` | An entry: key, name, image, slot |
| `LootTable` | `final readonly class` | The entries rolled with one die |
| `LootBox` | `final readonly class` | The tables a product rolls, in order; the fingerprint of all it gives |
| `Provenance` | `final readonly class` | The source and the licence of a table |
| `LootCatalog` | `final readonly class` | The tables and boxes of an application, by key |
| `Reading\CatalogReader` | `final readonly class` | A catalogue read from plain arrays |
| `Draw\PendingDraw` | `final readonly class` | A committed draw: secret seed and nonce, the commitment to a box; checks the client seed of a reveal |
| `Draw\LootDrawer` | `final readonly class` | Reveals a box from a pending draw, verifies a proof |
| `Draw\RevealedDraw` | `final readonly class` | A revealed draw, its result and its roll; its proof, rewards and version of the box included |
| `Draw\LootResult` | `final readonly class` | One face and one entry per table, and their source |
| `Draw\Pick` | `final readonly class` | The face and the entry of one table |
| `Draw\DrawSource` | `enum` | `Verifiable` or `Physical` |
| `Odds\TableOdds` | `final readonly class` | The objects of a table and their chances; the chance of the same object twice |
| `Odds\ObjectOdds` | `final readonly class` | One object of a table and the faces that give it |
| `Odds\BoxOdds` | `final readonly class` | What a purchase of boxes rolls and its chances of a repeat |
| `Odds\TableRepeat` | `final readonly class` | One table of a purchase: its rolls and its chance of a repeat |
| `Tier\BonusRolls` | `final readonly class` | Bonus rolls that raise the tier of a table; their odds |
| `Tier\TierClimb` | `final readonly class` | A roll raised by bonus rolls: first tier, bonuses, tier reached |
| `Code\ShopCode` | `final readonly class` | One character per die, written and read |
| `Code\DrawText` | `final readonly class` | The faces and the names on one line, written and read |
| `Exception\LootException` | `interface` | Every exception of the library |
| `Exception\InvalidLoot` | `final class` | A definition refused |
| `Exception\UnknownLoot` | `final class` | A box or a table the catalogue does not hold |
| `Exception\InvalidCode` | `final class` | A shop code or a draw text that does not read |
