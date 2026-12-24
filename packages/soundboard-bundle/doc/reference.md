# Reference

| Type | Role |
|---|---|
| `TilttekSoundboardBundle` | The bundle: its configuration and its services |
| `Domain\Soundboard` | The board, the ambiences and the playlists of a table, and who may press what |
| `Domain\Contract\SoundboardRepository` | The soundboard of each table |
| `Domain\Exception\RemoteRefused` | A press the soundboard keeps from the listener |
| `Domain\Exception\UnknownSound` | A table without a soundboard, or a key it does not hold |
| `Application\SoundboardRemote` | The seat of the current viewer, and the presses of the remote control |
| `Application\Seat` | The current viewer at a table, and its soundboard |
| `Application\RemoteOrder`, `Application\RemoteAction` | A press, read from the form of the remote control |
| `Application\PlayerCue` | What the players receive of a press |
| `Application\SoundboardTopics` | The topic of each table |
| `Application\PathSourceUrls` | The addresses of the sources under a base path |
| `Application\NoTableAccess` | Nobody listens |
| `Application\Contract\TableAccess` | Who the current viewer is at a table |
| `Application\Contract\CuePublisher` | Pushes each cue to the listeners |
| `Application\Contract\SourceUrls` | The address of each source |
| `Infrastructure\Configuration\ConfiguredSoundboards` | The soundboards of `tables` |
| `Infrastructure\Mercure\MercureCuePublisher` | Pushes each cue to the private topic of its table |
| `Infrastructure\Mercure\SoundboardSubscriptions` | The subscription of a seated listener, and its authorization cookie |
| `Infrastructure\Http\PlayerController` | The page of the player |
| `Infrastructure\Http\RemoteController` | The page of the remote control, and its presses |
| `Infrastructure\Http\SubscriptionController` | A new authorization for a player already on a page |
| `Infrastructure\Http\Routes` | The names of the routes, and the table and the seat of a path |
| `Infrastructure\Twig\SoundboardExtension` | `soundboard_player()`, `soundboard_remote()` and `soundboard_kit()` |
| `Infrastructure\Twig\SoundboardViews` | What the player and the remote control draw |
| `Infrastructure\Twig\KitComponents` | The names of the components of the UX kit, and the recipes the pages need |
| `Infrastructure\DependencyInjection\SoundboardServices` | Registers the services |
| `Infrastructure\DependencyInjection\KitSubdirectoryPass` | Names the components of the kit after the Toolkit's subdirectory, unless `kit_subdirectory` says it |

| Service | Public |
|---|---|
| `Tilttek\SoundboardBundle\Application\SoundboardRemote` | Yes |
| `Tilttek\SoundboardBundle\Application\SoundboardTopics` | Yes |
| `Tilttek\SoundboardBundle\Domain\Contract\SoundboardRepository` (alias) | Yes |
| `Tilttek\SoundboardBundle\Infrastructure\Twig\SoundboardExtension` | Yes |
| `Tilttek\SoundboardBundle\Infrastructure\Http\PlayerController`, `SubscriptionController`, `RemoteController` | Yes, controllers |
| `TableAccess`, `SourceUrls`, `CuePublisher` (aliases) | No |

| Stimulus controller | Role |
|---|---|
| `tilttek--soundboard-bundle--player` | Joins the table's sound, plays each cue at the listener's volumes, announces it |
| `tilttek--soundboard-bundle--remote` | Sends each button without leaving the page, and says what was sent |
