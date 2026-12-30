# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

## Who may watch a table

Implement `Tilttek\DiceTowerBundle\Application\Contract\TableAccess` and name the service in `table_access`. It answers
for the current viewer, from the application's own members and tables:

```php
use Phil\Resource\ResourceReference;
use Symfony\Bundle\SecurityBundle\Security;
use Tilttek\DiceTowerBundle\Application\Contract\TableAccess;

final readonly class TableMembers implements TableAccess
{
    public function __construct(private Security $security, private Seats $seats)
    {
    }

    public function canWatch(ResourceReference $table): bool
    {
        $user = $this->security->getUser();

        return null !== $user && $this->seats->isSeated($user->getUserIdentifier(), $table->id);
    }
}
```

The overlay, the subscription and the route of the missed entries all ask it; a viewer it refuses sees nothing and
reads nothing. A subscription given earlier stays open on the hub: when the application stops allowing a viewer, it
calls `DiceTower::renew($table)`, which moves the table to a new topic ([The tower in PHP](tower.md)).

## When a viewer loses access

Implement `Tilttek\DiceTowerBundle\Application\Contract\TableDepartures`: it names the events of the application that
end an access, and the tables each one concerns. The bundle listens to them and renews the topic of these tables, once
each:

```php
use App\Event\SeatLeft;
use Phil\Resource\ResourceReference;
use Tilttek\DiceTowerBundle\Application\Contract\TableDepartures;

final readonly class SeatDepartures implements TableDepartures
{
    public static function events(): array
    {
        return [SeatLeft::class];
    }

    public function tables(object $event): iterable
    {
        return $event instanceof SeatLeft ? [ResourceReference::of('table', $event->tableId)] : [];
    }
}
```

A service that implements it is tagged `tilttek_dice_tower.departures`. One that names no event, or a class that does not
exist, stops the compilation of the container. Dispatch the event once the access is gone: the pages ask for the new
topic at once, and `TableAccess` answers for them then. A renewal that fails is raised to the code that dispatched the
event. An access that expires on its own dispatches nothing: call `DiceTower::renew()` when it ends.

## Relays to other channels

Implement `Tilttek\DiceTowerBundle\Application\Contract\TowerRelay`: each service that implements it is tagged
`tilttek_dice_tower.relay` and receives every new entry. A relay to a chat channel — a Discord channel of the table,
for instance — is an adapter of its own package, which brings the client of that service; this package needs none.

```php
use Tilttek\DiceTowerBundle\Application\Contract\TowerRelay;
use Tilttek\DiceTowerBundle\Application\TowerEntry;

final readonly class ChannelRelay implements TowerRelay
{
    public function relay(TowerEntry $entry): void
    {
        // Find the channel of $entry->table, and post the totals of $entry->results.
    }
}
```

With `message_bus`, the relays are reached through that bus: the message, `RelayDrop`, carries the table and the
position only, and its handler reads the entry from the log. Route it to an asynchronous transport so that a slow
channel never delays a roll. A relay that fails is logged and the others still receive the entry.

## Publishers

`TowerPublisher` pushes each new entry to the viewers, and tells the viewers of a renewed topic, through `renewed()`,
to subscribe again. The bundle's publisher pushes to a Mercure hub; alias the interface to a service of yours to push
elsewhere:

```yaml
services:
    Tilttek\DiceTowerBundle\Application\Contract\TowerPublisher: '@App\Dice\SocketPublisher'
```

## Templates

Override the templates as for any bundle, under `templates/bundles/TilttekDiceTowerBundle/`:

| Template | What it draws |
|---|---|
| `overlay.html.twig` | The card, its list, the empty tower and the status line, with the values of the controller |
| `_entry.html.twig` | One entry |

An override keeps the words of each die and the values of the controller. An override of `overlay.html.twig` writes
`faces` and `names` with `JSON_FORCE_OBJECT`: an empty list stops the controller. It names the components of the kit through
`dice_tower_kit()`, so that it follows the application's subdirectory. The controller writes a new entry as
`_entry.html.twig` does: an override of the entry changes the controller's `item()` too.

## Translations

The words are in the `tilttek_dice_tower` domain, in English and French; add a file
`translations/tilttek_dice_tower.<locale>.yaml` for another language, with the keys of the bundle's files. The labels
of the faces and the texts of the rolls go through the translator of `TilttekDiceBundle`.
