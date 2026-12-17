<?php

declare(strict_types=1);

namespace Tilttek\Progression;

use Tilttek\Progression\Streak\SharedStreakBroken;
use Tilttek\Progression\Streak\StreakBroken;
use Tilttek\Progression\Streak\StreakInDanger;
use Tilttek\Progression\Streak\StreakStarted;

/**
 * Told when a subject levels up or down, reaches a milestone, when a member's run on a streak begins, when their streak
 * is in danger, or when it breaks, theirs or one they share: to notify them, to give a milestone's reward, to offer the
 * reminder, or to show it at once.
 */
interface ProgressionObserver
{
    public function leveledUp(LevelChange $change): void;

    public function leveledDown(LevelChange $change): void;

    public function milestoneReached(ReachedMilestone $reached): void;

    public function streakBroken(StreakBroken $broken): void;

    /**
     * A shared streak broke, told once: tell both members the same, never which of them missed the unit.
     */
    public function sharedStreakBroken(SharedStreakBroken $broken): void;

    /**
     * The member's run on the streak began — their first, or one after a run that broke —, and they have no reminder:
     * offer them one.
     */
    public function streakStarted(StreakStarted $started): void;

    /**
     * The member asked to be reminded, and the gesture of the unit is still to make.
     */
    public function streakInDanger(StreakInDanger $danger): void;
}
