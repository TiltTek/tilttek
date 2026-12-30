# Reference

| Type | Role |
|---|---|
| `TilttekDiceTowerBundle` | The bundle: its configuration and its services |
| `Domain\Model\TowerDrop` | A roll dropped in a table's tower: its position in that tower, the table, the roll, the roller and when, in UTC |
| `Domain\Model\TowerCursor` | The cursor of a table's tower: its last position and the generation of its topic |
| `Domain\Contract\TowerDropRepository` | The log of the towers and the cursor of each table |
| `Application\DiceTower` | Rolls dropped, entries read in order, missed entries read again, a roller's drops erased, a topic renewed |
| `Application\TowerEntry` | An entry as everyone at the table sees it, and its payload |
| `Application\TowerPage` | The entries after a position, and whether others follow them |
| `Application\RollSummary` | The bounded summary of a recorded roll |
| `Application\TowerTopics` | The topic of each table's tower, at its current generation |
| `Application\TowerRelays` | Hands each entry to the relays, at once or through a bus |
| `Application\Message\RelayDrop`, `Application\RelayDropHandler` | The message of a relay, with the table and the position, and its handler |
| `Application\Contract\TableAccess` | Whether the current viewer may watch a table |
| `Application\Contract\TableDepartures` | Names the events that end an access to tables, whose topics are then renewed |
| `Application\Contract\TowerPublisher` | Pushes each new entry to the viewers, and tells them of a renewed topic |
| `Application\Contract\TowerRelay` | Carries each new entry to another channel |
| `Application\NoTableAccess`, `Application\NoTowerPublisher` | Nobody may watch; nothing is pushed |
| `Infrastructure\Doctrine\BinaryKeysListener` | What the application names in `utf8mb4_bin` on MySQL and MariaDB, at the ORM's `loadClassMetadata` |
| `Infrastructure\Doctrine\DoctrineTowerDropRepository` | The log in Doctrine |
| `Infrastructure\Memory\InMemoryTowerDropRepository` | The log in memory, for tests |
| `Infrastructure\Mercure\MercureTowerPublisher` | Pushes each entry to the private topic of its table |
| `Infrastructure\Mercure\TowerSubscriptions` | The subscription of an allowed viewer, and its authorization cookie |
| `Infrastructure\Http\TowerEntriesController` | The route of the missed entries, and of the subscription to the current topic |
| `Infrastructure\Twig\DiceTowerExtension` | `dice_tower()`, `dice_tower_topic()` and `dice_tower_kit()` |
| `Infrastructure\Twig\TowerView` | What the overlay shows of an entry |
| `Infrastructure\Twig\KitComponents` | The names of the components of the UX kit, and the recipes the overlay needs |
| `Infrastructure\DependencyInjection\TowerServices` | Registers the services |
| `Infrastructure\DependencyInjection\KitSubdirectoryPass` | Names the components of the kit after the Toolkit's subdirectory, unless `kit_subdirectory` says it |

| Service | Public |
|---|---|
| `Tilttek\DiceTowerBundle\Domain\Contract\TowerDropRepository` | yes, an alias of the store's log |
| `Tilttek\DiceTowerBundle\Application\DiceTower` | yes |
| `Tilttek\DiceTowerBundle\Application\TowerTopics` | yes |
| `Tilttek\DiceTowerBundle\Application\Contract\TableAccess` | no, an alias of `table_access` or of `NoTableAccess` |
| `Tilttek\DiceTowerBundle\Application\Contract\TowerPublisher` | no, an alias of `MercureTowerPublisher` |
| `Tilttek\DiceTowerBundle\Application\TowerRelays` | no |
| `Tilttek\DiceTowerBundle\Application\RelayDropHandler` | no, with `message_bus` |
| `Tilttek\DiceTowerBundle\Infrastructure\Mercure\TowerSubscriptions` | yes |
| `Tilttek\DiceTowerBundle\Infrastructure\Http\TowerEntriesController` | yes |
| `Tilttek\DiceTowerBundle\Infrastructure\Twig\DiceTowerExtension` | yes, with Twig |

| Route | Path |
|---|---|
| `tilttek_dice_tower_entries` | `GET /dice-tower/{table}/entries?after={position}` |

The route answers `{"entries": […], "more": false, "hub": "…"}`: the entries, whether others follow them, and the address
to subscribe to, null without a hub.

| Assets | What they are |
|---|---|
| `assets/src/tower_controller.js` | The controller `tilttek--dice-tower-bundle--tower` |
| `assets/src/lib/entries.js` | The order, the words and the address of the entries |
