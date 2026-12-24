# Streaks

A `StreakRule` counts the days — or ISO weeks, with `StreakUnit::Week` — in a row a member makes one of the gestures
it reads, with the facts the activity's context must hold.

```php
new StreakRule('daily-play', ['game.played'], StreakUnit::Day, new Grace(1, 7));
```

## The member's day

A day is the member's, not the server's. A `TimezoneResolver` says the timezone of each activity: `FixedTimezone` for
a site whose members share one, `ContextTimezone('timezone', $fallback)` to read it from the activity's context, which
the application fills when it records the gesture, from the member's profile on the server, never from a value the
client sends: a client that picks the timezone of each gesture can place it in a 26-hour range and keep a daily streak
alive while acting every second day. Kept with the activity, the timezone stays the same in a rebuild,
even after the member moves. The state of a streak remembers the timezone of the member's last gesture, which the
sweep and the reads use.

## When the member's day starts

A member's day may end later than midnight: with a day that starts at 04:00, the game finished at 01:00 counts for the
evening before. A `Contract\DayStartResolver` says when each activity's day starts, in minutes after midnight in the
member's timezone: `FixedDayStart::at('04:00')` for every member, `ContextDayStart('day_start', $fallback)` to read a
time written `HH:MM` from the activity's context — filled from the member's profile on the server, for the same reason
as the timezone —, the fallback's when the context has none or one that is no time. `ProgressionProjection` takes it
as its last argument; without it, days start at midnight.

The wall clock decides, not the time elapsed since midnight: on the day the clocks go back, 03:30 is still before
04:00. A week starts at the start of its Monday. The state of a streak remembers the day start of the member's last
gesture with its timezone, and a rebuild reads each gesture's from the activity, as it was.

## Yesterday's gesture

A gesture counts for its own day, however late it reaches the journal: a game played offline and synced a week later
still fills its day. With a catch-up, written `HH:MM` — `'catch_up' => '06:00'` in `StreakRules::fromArray()`, or
`catchUp: 360` minutes —, a gesture recorded within that long after its day — or week — ends still counts for it; past
that, it counts for the day it is recorded in. The member who finishes yesterday's session at breakfast keeps the
streak; a gesture backdated by days does not. The moment it is recorded is the entry's, kept in the journal: a rebuild
places each gesture where it was placed.

## A streak on a schedule

A daily streak may ask only for some days of the week — the club that meets on Monday, Wednesday and Friday:
`'schedule' => ['mon', 'wed', 'fri']`, or `schedule: Schedule::of([...])`. The other days are neither asked for nor
counted: missing them breaks nothing, a gesture on them adds nothing. A weekend free of a streak is a schedule of the
five weekdays. A weekly streak has no schedule.

## Runs

`StreakCalculator` walks the units from the member's first active one. A run goes on through each active unit, which
adds one; through each kept unit — frozen, paused, excused — and each missed unit the grace forgives, which add nothing;
and breaks on any other missed unit. A schedule leaves out the days it does not ask for. The current unit is not over:
missing it breaks nothing yet. The units where nothing can change — before a run starts again, and from the current unit
on — are skipped, so the work grows with the active, frozen and forgiven units, not with the span of time between them.
`StreakStatus` gives the `current` run — 0 once broken —, the `best` run ever, the unit the run started and the last
active one, and the `graceLeft`.

## Grace

`new Grace(allowed, window)` forgives `allowed` missed units in any `window` units in a row: *one day a week* is
`new Grace(1, 7)`. A forgiven day keeps the run alive without adding to it.

## Frozen days

`$progression->freeze($member, 'daily-play', $day)` freezes the member's day holding the moment, read in their
timezone: a frozen day missed keeps the run alive without adding to it. The application decides who may freeze and
what it costs — a reward bought with points, a few a month — and `thaw()` undoes it, for a refund.

A friend may offer the freeze: `tilttek/exchange` reserves a reward as a gift, paid by the giver and held by the
recipient, and the application freezes the recipient's day before it confirms the reservation — or cancels it, the
points back with the giver, when `freeze()` returns false.

## A pause

A member may pause a streak — a vacation, an illness — when the streak allows it: `'pause_per_year' => 14` lets them
pause 14 days a year, counted by the calendar year of each day, the ISO year of each week; 0, the default, allows no
pause. `$progression->pause($member, 'daily-play', $from, $until)` pauses the days from `from` to `until`, excluded,
in the member's day: each keeps the run alive without adding to it, at no cost. A pause starts no earlier than today:
no one pauses a day already missed. `resume()` lifts it from today on. A pause past the allowance, or one that starts
in the past, is refused with a `StreakRefused`.

## Excused days

When the site fails — an outage, a closure —, `$progression->excuse(new Excuse('outage-12-12', $from, $until))` keeps
every member's streaks alive over the days it touches, in each member's own day, without making them longer, as a
frozen day does. It may name the streaks it excuses, all of them when it names none, and spans a year at most. Excuses
are kept apart from the journal: the sweep, the reads and a rebuild all see them. `lift()` takes one back, given by
mistake; `excuses()` lists them.

An excuse may also name the members it excuses — the players of a tournament held away, the volunteers of an event:
`new Excuse('tournament', $from, $until, ['daily-play'], [$alice, $bob])` keeps their streaks and no one else's. It
names each member once, a thousand at most; past that, the members' own frozen days serve better. `excusesOf($member)`
lists those that name the member, for an export; erasing the member takes them out of each, and an excuse that named
only them leaves with them, rather than becoming every member's.

## Shared streaks

Two members may keep a streak together: it moves on only on the days both make the gesture. One invites —
`$progression->invite($key, 'daily-play', $inviter, $invitee)` —, the other accepts — `accept($key, $invitee)` —, and
it counts from the day it was accepted, in each member's day; until then it counts nothing. A day one member played
and the other had kept — frozen, paused, excused — keeps the run; a day either missed is missed, forgiven by the grace
or breaking the run. `sharedStreak($key)` and `sharedStreaks($member)` give a `SharedStreakStatus`: the run the two are
on together, never which of them missed a day, so that no one is blamed for breaking it. Either member ends it with
`leave()`, which also declines or takes back an invitation.

A member is part of five shared streaks at most, invitations included — `Progression`'s `sharedLimit` argument changes
the limit —, and two members share a streak once. Both are checked, and the invitation written, under a lock of both
members: two invitations at the same instant cannot pass the limit together. `Progression`'s last argument is that
`Contract\SharedStreakLock`: `Lock\InMemorySharedStreakLock`, the default, holds within one process; an application
served by several processes gives `Lock\SymfonySharedStreakLock` on a `symfony/lock` factory whose store they all share
— Redis, the database, or a directory on one host. The locks are taken in the order of their names, so that two
invitations between the same members, made in opposite directions, never wait for each other.

The status of a shared streak is counted when it is read; the store also keeps the run it was last seen on, brought up
to date by each gesture of either member and by the sweep, to tell its break once:
`ProgressionObserver::sharedStreakBroken()` receives a `SharedStreakBroken` with the shared streak, the run the two had
reached and the last day both were active. Like the status, it never says which member missed the day: the application
tells both the same.

## The reminder of a streak in danger

The reminder is off until the member turns it on. When a run of theirs begins — their first on the streak, or one after
a run that broke —, `ProgressionObserver::streakStarted()` is told, unless they already have a reminder: the moment to
offer it. `StreakStarted::$resumed` tells the second case from the first, for a message that welcomes them back.
`$progression->remindAt($member, 'daily-play', '20:00')` turns it on at that time of the member's day,
`stopReminding()` turns it off, `reminder()` reads it.

`$progression->remind()`, run once an hour, tells `ProgressionObserver::streakInDanger()` of each member whose time
has come, in their own day, whose run is alive, and whose day asks for a gesture not yet made nor kept: once a day, or
on the last day of the week for a weekly streak. The `StreakInDanger` carries the run, the day still to make and the
grace left; the application hands it to its notifications, in a plain tone. An observer that fails is told again by
the next round. A reminder stopped, changed or erased while the round runs stays so, and the member is not told unless
the notice had already left; a new time is read by the next round.

## A streak broken

A streak breaks once, and `ProgressionObserver::streakBroken()` is told: by the member's next gesture, when it finds
the run they were on over, or by `$progression->sweep()`, which the application runs once an hour — members live across
timezones — and which looks only at the streaks still alive whose last active unit is past, and at the shared streaks
whose run was alive when last seen. A cancellation recounts a streak, and the shared streaks it moved, silently.
