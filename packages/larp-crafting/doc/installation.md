# Installation

```sh
composer require tilttek/larp-crafting
```

The package needs PHP 8.5 or later. It depends on `tilttek/crafting`, whose recipe book, crafter and inventory it
uses; `phil/resource`, which names the holder of the items — a character, a group; `psr/clock`, the clock of game time;
and `psr/event-dispatcher`, which carries the start and the end of each craft to the application.

## Wiring

`LarpCrafter` takes five services:

| Argument | What to give |
|---|---|
| `LarpRecipeBook` | The recipes and their rules, read at warm-up from the configuration. |
| `Tilttek\Crafting\Contract\Inventory` | The items of the holders, as the application keeps them: the stock of the game, a character's bag. `InMemoryInventory` in tests. |
| `JobStoreInterface` | Where the crafts live: the application's database, or `InMemoryJobStore` in tests. |
| `EventDispatcherInterface` | The PSR-14 dispatcher that receives `CraftStarted`, `CraftFinished` and `CraftInterrupted`. |
| `ClockInterface` | The PSR-20 clock that counts game time; in tests, a clock that can be moved. |

```php
use Tilttek\LarpCrafting\CardSigner;
use Tilttek\LarpCrafting\ItemCards;
use Tilttek\LarpCrafting\LarpCrafter;
use Tilttek\LarpCrafting\LarpRecipeBook;

$crafter = new LarpCrafter(LarpRecipeBook::fromArray($configuration['crafting']), $inventory, $jobs, $dispatcher, $clock);
$cards = new ItemCards(new CardSigner($secret, $previousSecrets));
```

Every service is immutable and keeps nothing between calls, so one instance serves every request of a long-running
worker. The secret of the cards is at least 32 bytes and comes from the application's secrets, never from the
configuration file.
