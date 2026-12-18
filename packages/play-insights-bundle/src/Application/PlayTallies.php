<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Application;

use Override;
use Tilttek\Badges\Award;
use Tilttek\Badges\AwardObserver;
use Tilttek\Badges\Badge;
use Tilttek\Progression\LevelChange;
use Tilttek\Progression\ProgressionObserver;
use Tilttek\Progression\ReachedMilestone;
use Tilttek\Progression\Streak\SharedStreakBroken;
use Tilttek\Progression\Streak\StreakBroken;
use Tilttek\Progression\Streak\StreakInDanger;
use Tilttek\Progression\Streak\StreakStarted;
use Tilttek\Quests\Duel\Duel;
use Tilttek\Quests\QuestCompleted;
use Tilttek\Quests\QuestObserver;

/**
 * The observer of quests, progression and badges that counts what they decide, and drops who it happened to: the
 * member, the subject and the activity are never read.
 *
 * A completed quest counts each of its steps succeeded; starts and failures are the application's to record, since the
 * library decides neither. A level up from 2 to 5 counts levels 3, 4 and 5 reached. A level down, a revoked badge, a
 * milestone and a streak count nothing.
 */
final readonly class PlayTallies implements QuestObserver, ProgressionObserver, AwardObserver
{
    public function __construct(
        private PlayRecorder $recorder,
    ) {
    }

    #[Override]
    public function completed(QuestCompleted $completed): void
    {
        foreach ($completed->quest->steps as $step) {
            $this->recorder->stepSucceeded($completed->quest->code, $step->code, $completed->completion->completedAt);
        }
    }

    #[Override]
    public function duelWon(Duel $duel): void
    {
    }

    #[Override]
    public function duelExpired(Duel $duel): void
    {
    }

    #[Override]
    public function leveledUp(LevelChange $change): void
    {
        for ($level = $change->from + 1; $level <= $change->to; ++$level) {
            $this->recorder->levelReached($change->track, $level, $change->at);
        }
    }

    #[Override]
    public function leveledDown(LevelChange $change): void
    {
    }

    #[Override]
    public function milestoneReached(ReachedMilestone $reached): void
    {
    }

    #[Override]
    public function streakBroken(StreakBroken $broken): void
    {
    }

    #[Override]
    public function sharedStreakBroken(SharedStreakBroken $broken): void
    {
    }

    #[Override]
    public function streakStarted(StreakStarted $started): void
    {
    }

    #[Override]
    public function streakInDanger(StreakInDanger $danger): void
    {
    }

    #[Override]
    public function awarded(Award $award, Badge $badge): void
    {
        $this->recorder->badgeUnlocked($badge->code, $award->awardedAt);
    }

    #[Override]
    public function revoked(Award $award, Badge $badge): void
    {
    }
}
