<?php

declare(strict_types=1);

namespace Tilttek\SessionScheduler\Tests\Unit\Fixture;

use Override;
use Throwable;
use Tilttek\SessionScheduler\Contract\DateProposer;
use Tilttek\SessionScheduler\Contract\SessionObserver;
use Tilttek\SessionScheduler\DateProposal;
use Tilttek\SessionScheduler\Event\ScheduleEvent;
use Tilttek\SessionScheduler\Event\SessionEvent;

/**
 * Records what the scheduler tells and proposes, in order, then fails for the sessions it is told to.
 */
final class Observed implements SessionObserver, DateProposer
{
    /** @var list<ScheduleEvent> */
    public array $events = [];

    /** @var array<string, Throwable> by session */
    public array $failures = [];

    /** @var list<DateProposal> */
    public array $proposals = [];

    #[Override]
    public function notify(ScheduleEvent $event): void
    {
        $this->events[] = $event;

        if ($event instanceof SessionEvent && isset($this->failures[$event->session])) {
            throw $this->failures[$event->session];
        }
    }

    #[Override]
    public function propose(DateProposal $proposal): void
    {
        $this->proposals[] = $proposal;
    }

    /**
     * The events told since the last call.
     *
     * @return list<ScheduleEvent>
     */
    public function take(): array
    {
        [$events, $this->events] = [$this->events, []];

        return $events;
    }
}
