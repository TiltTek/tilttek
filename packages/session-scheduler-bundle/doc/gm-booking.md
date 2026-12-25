# Booking a game master

A store or a convention may let its customers book a game master for a paid session. That is a use of
`phil/reservation-bundle` beside this bundle, rather than a feature of it: the reservation holds the time, the payment and
the free slots, and the session holds the table.

## Who does what

| Question | Package |
|---|---|
| When is this game master free, and is the slot still free? | `phil/reservation-bundle`, where each game master is a bookable resource. |
| Who pays, and what is refunded? | The payment of the application. |
| Who plays, who is absent, who replaces the game master? | This bundle. |

## From a reservation to a session

Once the reservation is confirmed, the application creates a series of one session, whose campaign is the reservation:

```php
use Phil\Recurrence\Frequency;
use Phil\Recurrence\RecurrenceRule;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionScheduler;

$series = new Series(
    'booking-'.$reservationId,
    'booking-'.$reservationId,
    $gameMaster,
    $startsAt,                                             // in the time zone of the place
    RecurrenceRule::of(Frequency::Weekly, count: 1),
    $players,
    minutes: 240,
    reminder: 24,
);

$session = $changes->make(static function (SessionScheduler $scheduler) use ($series): Session {   // ScheduleChanges
    $scheduler->createSeries($series);

    return $scheduler->add($series->id, $series->start, $series->gameMaster);
});
```

`CampaignDirectory` then names `booking-…` as the application wishes, and gives as members the game masters who may replace
one another.

## What the events are for

| Event | What the application does |
|---|---|
| `GameMasterAbsent` | Looks for a substitute among those free at that time, and calls `substitute()`. |
| `SessionCancelled` | Cancels the reservation, and starts the refund the terms of sale promise. |
| `SessionRescheduled` | Moves the reservation, or refuses to before the session moves. |

## A table of minors

The bundle knows no age. An application that offers sessions to minors does three things before it creates the series:

- it offers only the game masters whose background check is up to date, and gives no other from
  `CampaignDirectory::members()`, so that no substitute is chosen among the others;
- it has the parent book, and keeps their consent: `phil/guardian-consent` holds it;
- it forbids recording the session without that consent.

The law of the place says which check is asked, and how long it stands: ask a lawyer.
