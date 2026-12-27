# Extension points

The interfaces and the services below are those an application builds on. Until 1.0, a minor version may change them,
and the changelog says so.

## Who the viewer is

The bundle keeps no accounts: `NightAccess` answers for the current viewer.

```php
namespace App\Night;

use Symfony\Bundle\SecurityBundle\Security;
use Tilttek\GameNightBundle\Application\Contract\NightAccess;

final readonly class Access implements NightAccess
{
    public function __construct(
        private Security $security,
    ) {
    }

    public function member(): ?string
    {
        $user = $this->security->getUser();

        return $user instanceof Account ? 'member-'.$user->uuid : null;
    }

    public function plans(string $member): bool
    {
        return $this->security->isGranted('ROLE_HOST');
    }

    public function manages(string $member): bool
    {
        return $this->security->isGranted('ROLE_ADMIN');
    }
}
```

`Account` is that of the application. An identifier has 1 to 128 ASCII letters, digits, `_`, `.`, `:` or `-`, and starts
with a letter: an e-mail address does not fit, and a UUID needs a prefix. Keep it for the life of the account, and never
give it to another one. `plans()` and `manages()` are asked for the member who looks.

## The names of the members

```php
namespace App\Night;

use Tilttek\GameNightBundle\Application\Contract\MemberDirectory;

final readonly class Members implements MemberDirectory
{
    public function __construct(
        private Accounts $accounts,
    ) {
    }

    public function names(array $members, string $viewer): array
    {
        return $this->accounts->displayNames($members, for: $viewer);
    }

    public function hosts(): array
    {
        return $this->accounts->hosts();
    }
}
```

`Accounts` is a service of the application. Both methods give names by identifier. `hosts()` fills a list of choices: a
few hundred names at most.

`names()` also receives the member who reads the page: leave out a closed account, one the viewer blocked and one that
blocked them. A member left out reads as "A member". The page of who runs the night asks the same way: name everybody
there when your hosts must know who comes.

## The venues

`VenueDirectory` replaces the option `venues` when the application keeps its venues itself. `names()` gives the names of
the venues asked for, those no longer in use included; `open()` gives those where a night may be planned.

## The games

| Interface | What it gives |
|---|---|
| `Tilttek\GameNightBundle\Application\Contract\GameIndex` | The titles of the games, and a search by title that leaves out the games the catalogue hides. |
| `Tilttek\GameNightBundle\Application\Contract\ClubLibrary` | The games the club or the store keeps, the first 500 read. |
| `Tilttek\GameNight\Contract\ShelfReader` | The games the members can bring. The documentation of `tilttek/game-shelf` shows an adapter. |
| `Tilttek\GameNight\Contract\PlayJournal` | It keeps the games played, one for each `PlayedGame::$id`: without that check, a form sent twice logs two. The documentation of `tilttek/play-log` shows an adapter. |

```php
namespace App\Game;

use Tilttek\GameNightBundle\Application\Contract\GameIndex;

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

`Games` is a service of the application. Both methods give titles by identifier.

## The services

| Service | What it does |
|---|---|
| `Tilttek\GameNight\GameNights` | Plans, publishes and cancels the nights, changes their tables, their sign-ups and their votes. |
| `Tilttek\GameNight\Choice\GameChooser` | Suggests the games. |
| `Tilttek\GameNight\NightPlays` | Sends the games played to the play log, when `play_journal` names one. |
| `Tilttek\GameNightBundle\Application\NightReader` | The nights as a member may read them, a page at a time. |
| `Tilttek\GameNightBundle\Application\Contract\NightCatalog` | The nights of a query, a page at a time, and the removal of one. |
| `Tilttek\GameNightBundle\Application\NightForgetter` | Takes a member out of every night. |

`GameNights` never checks who asks: give a reader what `NightReader` returns, and check `NightReader::run()` before a
change only a host makes.

## The events

`NightPublished`, `NightFull`, `NightCancelled` and `SeatOffered`, of `Tilttek\GameNight\Event`, go through the event
dispatcher once the night is written. They name identifiers only, and none is repeated.

```php
namespace App\Night;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Tilttek\GameNight\Event\SeatOffered;

#[AsEventListener]
final readonly class TellOfferedPlace
{
    public function __construct(
        private MessageBusInterface $bus,
    ) {
    }

    public function __invoke(SeatOffered $event): void
    {
        $this->bus->dispatch(new PlaceOffered($event->night, $event->member));
    }
}
```

`PlaceOffered` is a message of the application, whose handler writes to the member: the bundle sends nothing itself. A
listener that throws is written to the log as an error, the next events still go, and the page answers as usual, since
the night is kept already. An event lost that way is not sent again: hand the work to a queue, as above.

## The templates

The pages extend `layout` and fill its blocks `title` and `body`. Replace one in the usual way of Symfony:

```twig
{# templates/bundles/TilttekGameNightBundle/_facts.html.twig #}
```

The classes start with `tilttek-game-night`. The style sheet of the bundle, linked by `_nav.html.twig`, only lays out
the lists and the lines of buttons; the kit and the application dress the pages.
