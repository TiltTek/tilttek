# Events

The projection, the sweep and the reminders tell the application's event dispatcher:

| Event | Dispatched when | Carries |
|---|---|---|
| `Tilttek\ProgressionBundle\Infrastructure\Event\LevelUp` | A subject reaches a higher level of a track | `change`: a `LevelChange` (track, subject, season, from, to, moment, activity) |
| `Tilttek\ProgressionBundle\Infrastructure\Event\LevelDown` | A cancellation takes a subject back to a lower level | `change` |
| `Tilttek\Progression\ReachedMilestone` | A subject passes a milestone, once per season | track, milestone, subject, member, season, moment, activity |
| `Tilttek\Progression\Streak\StreakBroken` | A member's streak breaks, once | streak, member, length, last active unit, moment |
| `Tilttek\Progression\Streak\SharedStreakBroken` | A shared streak breaks, once, never saying which member missed the day | the shared streak (key, streak, both members), length, last unit both were active, moment |
| `Tilttek\Progression\Streak\StreakStarted` | A member's run on a streak begins — their first, or one after a run that broke — and they have no reminder: offer it | streak, member, unit, moment, whether it resumes |
| `Tilttek\Progression\Streak\StreakInDanger` | A member's reminder time has come and their day still asks for its gesture | streak, member, current run, unit, grace left, moment |

## Offering the reminder

The reminder of a streak in danger stays off until the member turns it on: a listener of `StreakStarted` offers it —
a notice with a button —, and the controller that receives the answer calls
`$progression->remindAt($member, $streak, '20:00')`; `StreakStarted::$resumed` lets the notice welcome back a member
whose last run broke. A listener of `StreakInDanger` hands it to the notifications, in a plain tone: the run, and what
is left to do today. A listener of `SharedStreakBroken` tells both members the same thing: the run they reached
together, never who missed the day.

## Rewarding a milestone

```php
#[AsEventListener]
final readonly class RewardMilestones
{
    public function __construct(private Points $points) {}

    public function __invoke(ReachedMilestone $reached): void
    {
        $this->points->grant($reached->member, 100, 'milestone:'.$reached->track.':'.$reached->milestone.':'.$reached->subject->toString().':'.$reached->season);
    }
}
```

The key makes the grant written once even if the listener runs twice — and it may: `LevelUp`, `ReachedMilestone`,
`StreakBroken`, `SharedStreakBroken` and `StreakInDanger` are dispatched at least once. A listener that fails leaves its
notice due, kept in the `delivered` column of the gains and the milestones, and the event is dispatched again when the
entry is handed again, with the subject's next activity, or through `ProgressionProjection::deliver()`. During a rebuild
only the levels above those held before are told, and neither a level lost nor a broken streak is; milestones are never
told again.
