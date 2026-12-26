# Extension points

The interfaces and the services below are those an application builds on. Until 1.0, a minor version may change them,
and the changelog says so.

## Who the viewer is

```php
namespace App\Contest;

use Symfony\Bundle\SecurityBundle\Security;
use Tilttek\CosplayContestBundle\Application\Contract\ContestAccess;

final readonly class Access implements ContestAccess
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

    public function organizes(string $member, string $contest): bool
    {
        return $this->security->isGranted('ROLE_CONTESTS');
    }

    public function creates(string $member): bool
    {
        return $this->security->isGranted('ROLE_CONTESTS');
    }
}
```

An identifier is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit.

## Who may be named

`ContestantDirectory` gives the names, the members one may enter with, and those who may judge a contest. Being named
in a group takes one of a person's entries: offer friends, or members who agreed. Anyone may leave a group on the page
of the contest.

## The badges

```php
namespace App\Contest;

use Tilttek\CosplayContestBundle\Application\Badge;
use Tilttek\CosplayContestBundle\Application\Contract\BadgeReader;

final readonly class Badges implements BadgeReader
{
    public function __construct(
        private Tickets $tickets,
    ) {
    }

    public function read(string $contest, string $code): ?Badge
    {
        $ticket = $this->tickets->ofSignedCode($code);

        return null === $ticket ? null : new Badge($ticket->id, $ticket->member);
    }
}
```

Codes are signed or drawn at random, so that nobody guesses one, and the attempts are limited in `read()`. The
identifier of the badge stays the same when its code is printed again.

## The music

`MusicLibrary` keeps the files of 20 MB at most, in a sound format, and gives a new reference for each. The bundle calls
`forget()` when an entry is refused, withdrawn, erased or gets another file, and when its contest is deleted.

## The services

| Service | What it does |
|---|---|
| `Registry` | Registers, corrects and withdraws the entries; opens, configures and deletes the contests. |
| `Stage` | Draws, changes and publishes the running order. |
| `JuryRoom` | Names the judges, keeps their scores and gives the standings. |
| `PublicPoll` | Casts and counts the votes. |
| `Ceremony` | Previews, announces and takes back the awards. |
| `ShowStore` | Reads a contest whole, as a `Show`. |

They check the rules of the contest, not who asks: check that before you call them. A refusal is a `ContestRefused`,
whose `reason` is a word the pages translate; an unknown contest is a `ContestNotFound`.

## The events

| Event | When |
|---|---|
| `EntryRegistered` | An entry is registered, or on the waitlist: read its status. |
| `EntryPromoted` | An entry gets a place after waiting: tell its contestants. |
| `EntryWithdrawn` | An entry leaves the contest. |
| `RunningOrderPublished` | The running order is published. |
| `AwardsAnnounced` | The awards are announced. |

They go out once the change is kept. A listener that fails undoes nothing: its error goes to the log, and the member
gets the usual answer. When your application calls a service inside its own transaction, the events go out before you
commit.

## The templates

Replace one in `templates/bundles/TilttekCosplayContestBundle/`. The texts are in the domain `tilttek_cosplay_contest`.
