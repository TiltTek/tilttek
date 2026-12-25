# Extension points

The interfaces and the services below are those an application builds on. Until 1.0, a minor version may change them, and
the changelog says so.

## Who the viewer is

The bundle keeps no accounts: `SessionAccess` answers for the current viewer.

```php
namespace App\Session;

use Symfony\Bundle\SecurityBundle\Security;
use Tilttek\SessionSchedulerBundle\Application\Contract\SessionAccess;

final readonly class Access implements SessionAccess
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
}
```

`Account` is that of the application. An identifier has 1 to 128 ASCII letters, digits, `_`, `.`, `:` or `-`, and starts
with a letter: an e-mail address does not fit, and a UUID needs a prefix. Keep it for the life of the account, and never
give it to another one.

## The campaigns

```php
namespace App\Session;

use Tilttek\SessionSchedulerBundle\Application\Contract\CampaignDirectory;

final readonly class Campaigns implements CampaignDirectory
{
    public function __construct(
        private Tables $tables,
    ) {
    }

    public function names(array $campaigns): array
    {
        return $this->tables->titles($campaigns);
    }

    public function runBy(string $member): array
    {
        return $this->tables->titlesRunBy($member);
    }

    public function members(string $campaign): array
    {
        return $this->tables->membersOf($campaign);
    }
}
```

`Tables` is a service of the application. `names()` and `runBy()` give names by identifier. `runBy()` is the right to create
a series: a member runs the series they created, whatever it answers later. `members()` gives those who may be players,
substitutes or the next game master.

## The names of the members

`MemberDirectory::names()` gives the names of the members asked for, by identifier. A member left out reads as "A member".

## The reminders

`ReminderSender::send()` tells one member of one session: [Reminders](reminders.md) shows one.

## The dates put to the members

`date_proposer` names a service implementing `Tilttek\SessionScheduler\Contract\DateProposer`. It receives a `DateProposal`:
the series, the session to replace or null, the dates, the members and the length. It opens a poll, with
`phil/scheduling-poll-bundle` for instance, or writes to the members; the documentation of `tilttek/session-scheduler` shows
an adapter. When the members have chosen, the application calls the scheduler back:

```php
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionScheduler;

$changes->make(static fn (SessionScheduler $scheduler): Session => null === $replaced
    ? $scheduler->add($series, $chosen, $gameMaster)
    : $scheduler->reschedule($replaced, $chosen, $gameMaster));
```

A date may be refused by then: past, or the session cancelled meanwhile. Catch `SchedulerException`, and ask again. A
proposer that throws stops the page: the dates have not been put to anybody.

## The services

| Service | What it does |
|---|---|
| `Tilttek\SessionSchedulerBundle\Application\ScheduleChanges` | Makes a change with the scheduler of the library, whole or not at all. |
| `Tilttek\SessionScheduler\SessionScheduler` | The scheduler itself. |
| `Tilttek\SessionSchedulerBundle\Application\ScheduleReader` | The series and the sessions as a member may read them. |
| `Tilttek\SessionSchedulerBundle\Application\Reminders` | Hands over the reminders due, when `reminder_sender` is set. |
| `Tilttek\SessionSchedulerBundle\Application\CalendarFeeds` | Draws and removes the calendar addresses. |
| `Tilttek\SessionSchedulerBundle\Application\MemberForgetter` | Takes a member out of the whole schedule. |

The scheduler checks that the member it is given may make the change, and trusts the application that they are who they
say: pass it `SessionAccess::member()`, never a value of the request.

## The events

The events of `Tilttek\SessionScheduler\Event` go through the event dispatcher once the change is written, all of them
together for a change of several sessions. They name identifiers only, and none is repeated.

```php
namespace App\Session;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Tilttek\SessionScheduler\Event\SessionRescheduled;

#[AsEventListener]
final readonly class TellNewDate
{
    public function __construct(
        private MessageBusInterface $bus,
    ) {
    }

    public function __invoke(SessionRescheduled $event): void
    {
        $this->bus->dispatch(new WriteNewDate($event->session));
    }
}
```

`WriteNewDate` is a message of the application, whose handler writes to the players: the bundle sends nothing itself. A
listener that throws is written to the log as an error, the next events still go, and the page answers as usual, since the
sessions are kept already. An event lost that way is not sent again: hand the work to a queue, as above.

An answer given elsewhere, such as a button in a chat, goes through `ScheduleChanges` with `confirm()` or `absent()`, once
the application knows which member pressed it.

## The templates

The pages extend `layout` and fill its blocks `title` and `body`. Replace one in the usual way of Symfony:

```twig
{# templates/bundles/TilttekSessionSchedulerBundle/_when.html.twig #}
```

The classes start with `tilttek-session-scheduler`. The style sheet of the bundle, linked by `_nav.html.twig`, only lays
out the lists and the lines of buttons; the kit and the application dress the pages.
