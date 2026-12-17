<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\Progression\LevelChange;
use Tilttek\Progression\ProgressionObserver;
use Tilttek\Progression\ReachedMilestone;
use Tilttek\Progression\Streak\SharedStreakBroken;
use Tilttek\Progression\Streak\StreakBroken;
use Tilttek\Progression\Streak\StreakInDanger;
use Tilttek\Progression\Streak\StreakStarted;

/**
 * An observer that writes down what it is told, one line each.
 */
final class Recorder implements ProgressionObserver
{
    /**
     * @var list<string>
     */
    public array $told = [];

    public function clear(): void
    {
        $this->told = [];
    }

    #[Override]
    public function leveledUp(LevelChange $change): void
    {
        $this->told[] = \sprintf('up %s %s %s %d→%d %s', $change->track, $change->subject->toString(), $change->season, $change->from, $change->to, $change->activity);
    }

    #[Override]
    public function leveledDown(LevelChange $change): void
    {
        $this->told[] = \sprintf('down %s %s %s %d→%d %s', $change->track, $change->subject->toString(), $change->season, $change->from, $change->to, $change->activity);
    }

    #[Override]
    public function milestoneReached(ReachedMilestone $reached): void
    {
        $this->told[] = \sprintf('milestone %s %s %s %s', $reached->track, $reached->milestone, $reached->subject->toString(), $reached->season);
    }

    #[Override]
    public function streakBroken(StreakBroken $broken): void
    {
        $this->told[] = \sprintf('broken %s %s %d %d %s', $broken->streak, $broken->member->toString(), $broken->length, $broken->lastActive, $broken->at->format('Y-m-d H:i'));
    }

    #[Override]
    public function sharedStreakBroken(SharedStreakBroken $broken): void
    {
        $this->told[] = \sprintf('shared-broken %s %s %d %d %s', $broken->shared->key, $broken->shared->streak, $broken->length, $broken->lastActive, $broken->at->format('Y-m-d H:i'));
    }

    #[Override]
    public function streakStarted(StreakStarted $started): void
    {
        $this->told[] = \sprintf('started %s %s %d %s', $started->streak, $started->member->toString(), $started->unit, $started->at->format('Y-m-d H:i')).($started->resumed ? ' resumed' : '');
    }

    #[Override]
    public function streakInDanger(StreakInDanger $danger): void
    {
        $this->told[] = \sprintf('danger %s %s %d %d %d %s', $danger->streak, $danger->member->toString(), $danger->current, $danger->unit, $danger->graceLeft, $danger->at->format('Y-m-d H:i'));
    }
}
