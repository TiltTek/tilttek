<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Infrastructure\Event;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\Progression\LevelChange;
use Tilttek\Progression\ProgressionObserver;
use Tilttek\Progression\ReachedMilestone;
use Tilttek\Progression\Streak\SharedStreakBroken;
use Tilttek\Progression\Streak\StreakBroken;
use Tilttek\Progression\Streak\StreakInDanger;
use Tilttek\Progression\Streak\StreakStarted;

/**
 * Turns what the projection, the sweep and the reminders tell into events of the application's event dispatcher:
 * `LevelUp` and `LevelDown` around the level change, the `ReachedMilestone`, `StreakBroken`, `SharedStreakBroken`,
 * `StreakStarted` and `StreakInDanger` of the library as they are.
 */
final readonly class DispatchingObserver implements ProgressionObserver
{
    public function __construct(
        private EventDispatcherInterface $dispatcher,
    ) {
    }

    #[Override]
    public function leveledUp(LevelChange $change): void
    {
        $this->dispatcher->dispatch(new LevelUp($change));
    }

    #[Override]
    public function leveledDown(LevelChange $change): void
    {
        $this->dispatcher->dispatch(new LevelDown($change));
    }

    #[Override]
    public function milestoneReached(ReachedMilestone $reached): void
    {
        $this->dispatcher->dispatch($reached);
    }

    #[Override]
    public function streakBroken(StreakBroken $broken): void
    {
        $this->dispatcher->dispatch($broken);
    }

    #[Override]
    public function sharedStreakBroken(SharedStreakBroken $broken): void
    {
        $this->dispatcher->dispatch($broken);
    }

    #[Override]
    public function streakStarted(StreakStarted $started): void
    {
        $this->dispatcher->dispatch($started);
    }

    #[Override]
    public function streakInDanger(StreakInDanger $danger): void
    {
        $this->dispatcher->dispatch($danger);
    }
}
