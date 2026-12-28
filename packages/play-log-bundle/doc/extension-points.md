# Extension points

The interfaces and the services below are those an application builds on. Until 1.0, a minor version may change them,
and the changelog says so.

## Who the viewer is

The bundle keeps no accounts: `PlayerAccess` answers for the current viewer.

```php
namespace App\Play;

use Symfony\Bundle\SecurityBundle\Security;
use Tilttek\PlayLogBundle\Application\Contract\PlayerAccess;

final readonly class PlayAccess implements PlayerAccess
{
    public function __construct(
        private Security $security,
        private Clubs $clubs,
    ) {
    }

    public function member(): ?string
    {
        $user = $this->security->getUser();

        return $user instanceof Account ? 'member-'.$user->uuid : null;
    }

    public function groups(string $member): array
    {
        return $this->clubs->namesOf($member);
    }
}
```

`Account` and `Clubs` are those of the application. An identifier has 1 to 128 ASCII letters, digits, `_`, `.`, `:` or
`-`, and starts with a letter: an e-mail address does not fit, and a UUID needs a prefix. Keep it for the life of the
account, and never give it to another one. `groups()` gives the names by identifier; a member reads every play of these
groups.

## The names of the members

```php
namespace App\Play;

use Tilttek\PlayLogBundle\Application\Contract\PlayerDirectory;

final readonly class Players implements PlayerDirectory
{
    public function __construct(
        private Accounts $accounts,
    ) {
    }

    public function names(array $members, string $viewer): array
    {
        return $this->accounts->displayNames($members, $viewer);
    }

    public function companions(string $member): array
    {
        return $this->accounts->friendsOf($member);
    }
}
```

`Accounts` is a service of the application. Both methods give names by identifier. `names()` leaves out who has no name
to show to this viewer: a closed account, a member who blocked them or whom they blocked. `companions()` fills a list
of choices: a few hundred names at most, without those who do not want to be found. A member left out of `names()`
reads as "A member" in a play, and has no line in the statistics.

## The search of the games

```php
namespace App\Game;

use Tilttek\PlayLogBundle\Application\Contract\GameIndex;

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

`Games` is a service of the application. Both methods give titles by identifier. Leave out of `search()` the games the
catalogue hides: a play cannot be logged for them.

## The consent given beforehand

`Tilttek\PlayLog\Contract\PlayerConsent` says whether a member agreed to be linked to the plays another one logs in a
group. It receives that group, or null for a play of no group, and answers for it only. It is asked for each seat not
confirmed yet, when the play is logged and at each correction, and for every seat of another member when the play goes
to another group; a refusal always wins over it.

## The services

| Service | What it does |
|---|---|
| `Tilttek\PlayLog\PlayLog` | Logs, corrects and deletes the plays, confirms and declines the seats, forgets a member. |
| `Tilttek\PlayLog\PlayStatistics` | The statistics of a member or of a group. |
| `Tilttek\PlayLogBundle\Application\PlayReader` | The plays as a member may read them, a page at a time. |

`PlayLog` checks who logged a play, never who reads it: give a reader what `PlayReader` returns.

## The events

`PlayRecorded`, `PlayCorrected`, `PlayDeleted`, `SeatLinked`, `SeatPending` and `SeatUnlinked`, of
`Tilttek\PlayLog\Event`, go through the event dispatcher once the play is written. They name identifiers only.

- `SeatPending` is the moment to tell a member that somebody seated them, or that another group reads a play they
  had confirmed: the bundle sends no message.
- `SeatLinked` and `SeatUnlinked` feed an activity journal. A correction that changes only the game sends
  `PlayCorrected` alone: read the play again there, or the journal keeps the old game.

A listener that throws is written to the log as an error, the next events still go, and the page answers as usual, since
the play is kept already. An event lost that way is not sent again: hand slow or fragile work to a queue.

## The templates

The pages extend `layout` and fill its block `body`. Replace one in the usual way of Symfony:

```twig
{# templates/bundles/TilttekPlayLogBundle/_facts.html.twig #}
```

The classes start with `tilttek-play-log`. The style sheet of the bundle, linked by `_nav.html.twig`, only lays out the
lists, the tables and the lines of the players; the kit and the application dress the pages.
