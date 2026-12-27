# Extension points

The interfaces and the services below are those an application builds on. Until 1.0, a minor version may change them,
and the changelog says so.

## Who the viewer is

The bundle keeps no accounts: `ShelfAccess` answers for the current viewer.

```php
namespace App\Shelf;

use Symfony\Bundle\SecurityBundle\Security;
use Tilttek\GameShelfBundle\Application\Contract\ShelfAccess;

final readonly class Access implements ShelfAccess
{
    public function __construct(
        private Security $security,
        private Blocks $blocks,
    ) {
    }

    public function member(): ?string
    {
        $user = $this->security->getUser();

        return $user instanceof Account ? 'member-'.$user->uuid : null;
    }

    public function opens(?string $viewer, string $owner): bool
    {
        return null === $viewer || !$this->blocks->between($viewer, $owner);
    }
}
```

`Account` and `Blocks` are those of the application. An identifier has 1 to 128 ASCII letters, digits, `_`, `.`, `:` or
`-`, and starts with a letter: an e-mail address does not fit, and a UUID needs a prefix. Keep it for the life of the
account, and never give it to another one: it is in the address of a shelf that is shown.

`opens()` is asked before another member's shelf is read. Answering yes shows nothing more than what that member chose.

## The names of the members

```php
namespace App\Shelf;

use Tilttek\GameShelfBundle\Application\Contract\MemberDirectory;

final readonly class Members implements MemberDirectory
{
    public function __construct(
        private Accounts $accounts,
    ) {
    }

    public function names(?string $viewer, array $members): array
    {
        return $this->accounts->displayNamesFor($viewer, $members);
    }
}
```

`Accounts` is a service of the application, which gives by identifier the names that the viewer may read, null being a
visitor. A member left out reads as "A member".

## The games

```php
namespace App\Game;

use Tilttek\GameShelfBundle\Application\Contract\GameIndex;

final readonly class GameSearch implements GameIndex
{
    public function __construct(
        private Games $games,
    ) {
    }

    public function titles(array $games): array
    {
        return $this->games->titlesOf($games);
    }

    public function search(string $text, int $limit): array
    {
        return $this->games->matching($text, $limit);
    }
}
```

`Games` is a service of the application. Both methods give titles by identifier, and the search leaves out the games the
catalogue hides. `tilttek/game-night-bundle` has an interface of the same shape: one class may implement both.

## The game nights

With `tilttek/game-night` installed, the bundle registers an adapter that gives a night the games of the members who
agreed:

```yaml
# config/packages/tilttek_game_night.yaml
tilttek_game_night:
    shelf_reader: Tilttek\GameShelfBundle\Infrastructure\Night\MemberShelves
```

Both bundles must know a member by the same identifier. Another service reads the same games through `NightGames::of()`.
Do not use `GameShelves::bringable()` of the library for that: it follows the visibility of the shelf, not the member's
choice for the nights.

## The services

| Service | What it does |
|---|---|
| `Tilttek\GameShelf\GameShelves` | Places and removes the copies, the wishes and the notes. |
| `Tilttek\GameShelfBundle\Application\Sharing` | Keeps who sees the shelf, the wishlist and the games for the nights. |
| `Tilttek\GameShelfBundle\Application\CollectionImports` | Imports a collection file, when `catalog_store` is set. |
| `Tilttek\GameShelfBundle\Application\NightGames` | The games members can bring to a night. |
| `Tilttek\GameShelfBundle\Application\ShelfForgetter` | Removes the shelf of a member. |

`GameShelves` never checks who asks: read another member's shelf through `GameShelves::view()`, with the `Viewer` that
applies.

## The events

`CopyAdded`, `CopyRemoved`, `CopyOfferedForTrade`, `CopyWithdrawnFromTrade`, `GameWished` and `WishWithdrawn`, of
`Tilttek\GameShelf\Event`, go through the event dispatcher once the shelf is written. They name identifiers only.

```php
namespace App\Trade;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Tilttek\GameShelf\Event\CopyOfferedForTrade;

#[AsEventListener]
final readonly class ListOfferedCopy
{
    public function __construct(
        private MessageBusInterface $bus,
    ) {
    }

    public function __invoke(CopyOfferedForTrade $event): void
    {
        $this->bus->dispatch(new CopyOffered($event->member, $event->copy, $event->game));
    }
}
```

`CopyOffered` is a message of the application. An event is sent whatever the visibility of the shelf: its handler checks
that the member shows it before it tells anyone. A first import may send thousands of them: hand the work to a queue, as
above.

A listener that throws is written to the log as an error, the next events still go, and the page answers as usual, since
the shelf is kept already. An event lost that way is not sent again.

## The templates

The pages extend `layout` and fill its blocks `title` and `body`. Replace one in the usual way of Symfony:

```twig
{# templates/bundles/TilttekGameShelfBundle/_copy.html.twig #}
```

The classes start with `tilttek-game-shelf`. The style sheet of the bundle, linked by `_nav.html.twig`, only lays out
the lists and the lines of buttons; the kit and the application dress the pages.
