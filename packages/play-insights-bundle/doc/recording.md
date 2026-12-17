# Recording play

Every count goes through `PlayRecorder`, which takes what happened and a moment — the clock's now when none is given —
and never a player, a member or a session.

| Method | Counts |
|---|---|
| `stepStarted($quest, $step)` | A quest step started. |
| `stepSucceeded($quest, $step)` | A quest step succeeded. |
| `stepFailed($quest, $step)` | A quest step failed: abandoned, timed out, lost. |
| `badgeUnlocked($badge)` | A badge unlocked. |
| `levelReached($track, $level)` | A level reached on a progression track. |
| `diceRolled($die, $count)` | Dice of one type rolled: `diceRolled('d6', 3)` for 3d6; 1 to 1,000 at a time. |

Names and parts are codes of a catalogue: 1 to 64 letters, digits, dots, dashes, underscores or `%` (for `d%`). A
value shaped like an identifier — a UUID, a ULID, 16 hexadecimal or 10 decimal digits in a row — is refused with
`InvalidTally`, and so is an e-mail address, whose `@` is not a code's.

## From quests, progression and badges

`PlayTallies` is an observer of the three libraries — `QuestObserver`, `ProgressionObserver` and `AwardObserver` — that
reads what they decide and drops who it happened to:

| Event | Counts |
|---|---|
| A quest completed | Each of its steps succeeded, on the day of the completion. |
| A level up, from 2 to 5 | Levels 3, 4 and 5 reached. |
| A badge awarded | The badge unlocked, on the day of the award. |
| A level down, a badge revoked, a milestone, a streak, a duel | Nothing. |

The bundle listens to the `QuestCompleted` that `tilttek/quests-bundle` dispatches. The level ups of
`tilttek/progression-bundle` and the awards of `tilttek/badges-bundle` reach the event dispatcher in events of their
own, which the application passes on:

```php
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Tilttek\BadgesBundle\Infrastructure\Event\BadgeAwarded;
use Tilttek\PlayInsightsBundle\Application\PlayTallies;
use Tilttek\ProgressionBundle\Infrastructure\Event\LevelUp;

final readonly class PlayInsightsListener
{
    public function __construct(private PlayTallies $tallies) {}

    #[AsEventListener]
    public function onLevelUp(LevelUp $event): void
    {
        $this->tallies->leveledUp($event->change);
    }

    #[AsEventListener]
    public function onBadgeAwarded(BadgeAwarded $event): void
    {
        $this->tallies->awarded($event->award, $event->badge);
    }
}
```

The libraries decide when a quest is complete, not when a step starts or fails: the application records those with
`stepStarted()` and `stepFailed()`. With `PlayTallies` listening, it does not record the successes again.

## Level 1 and the drop-off

A level up counts the levels above the one left: nobody reaches level 1 by levelling up. For the drop-off at level 1,
the application calls `levelReached($track, 1)` as a player starts on the track.
