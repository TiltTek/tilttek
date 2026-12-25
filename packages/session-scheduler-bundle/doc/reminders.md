# Reminders

A series sets one reminder, 1 to 168 hours before each session, or none. The bundle finds the reminders due and hands each
to the `ReminderSender` of the application, which writes to the member.

## When one goes

The task runs every five minutes, by Symfony Scheduler or a cron ([installation](installation.md#the-reminders)). Each pass
takes the planned sessions that have not started and whose reminder is due, and hands over the reminders that have not gone:

- once per member and per start: a session moved is reminded again for its new start;
- to who runs the session and to the players, without those who said they are absent;
- after the session is read again: one cancelled or moved a moment before gives none.

A session planned, moved, or given a longer delay after its reminder was due is reminded at the next pass. A worker stopped
for a while loses no reminder of a session still to come.

## When one fails

A `ReminderSender` that throws is logged, and the reminder is tried again at every pass until the session starts. Hand the
work to a queue, whose own retries are better spaced.

The reminder is marked before it is sent. A worker killed between the two loses it: a member is never reminded twice for
the same start, and in that rare case not at all.

## A sender

```php
namespace App\Session;

use Symfony\Component\Messenger\MessageBusInterface;
use Tilttek\SessionSchedulerBundle\Application\Contract\ReminderSender;
use Tilttek\SessionSchedulerBundle\Application\SessionReminder;

final readonly class QueuedReminders implements ReminderSender
{
    public function __construct(
        private MessageBusInterface $bus,
    ) {
    }

    public function send(SessionReminder $reminder): void
    {
        $this->bus->dispatch(new WriteReminder($reminder->session, $reminder->member, $reminder->startsAt));
    }
}
```

`WriteReminder` is a message of the application. Its handler reads the session again before it writes, since the
session may be cancelled, or an absence announced, while the message waits:

```php
use Tilttek\SessionScheduler\Exception\ScheduleNotFound;
use Tilttek\SessionScheduler\SessionStatus;

try {
    $read = $reader->session($message->session, $message->member);   // Application\ScheduleReader
} catch (ScheduleNotFound) {
    return;   // the member left the series
}

if (
    SessionStatus::Planned !== $read->session->status
    || $read->session->startsAt != $message->startsAt
    || !$read->takesPart($message->member)
    || true === $read->reply($message->member)?->isAbsent()
) {
    return;
}
```

`SessionReminder` carries the member, the campaign, the series, the session, its start and its end in the time zone of the
series, and `runs`, true for who runs it.
