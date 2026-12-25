<?php

declare(strict_types=1);

namespace Tilttek\Downtime\Tests\Unit\Fixture;

use Override;
use Throwable;
use Tilttek\Downtime\Contract\DowntimeObserver;
use Tilttek\Downtime\Event\DowntimeEvent;

/**
 * Records what the service tells, in order, then fails for the entries it is told to.
 */
final class Observed implements DowntimeObserver
{
    /** @var list<DowntimeEvent> */
    public array $events = [];

    /** @var array<string, Throwable> by entry */
    public array $failures = [];

    #[Override]
    public function notify(DowntimeEvent $event): void
    {
        $this->events[] = $event;

        if (isset($this->failures[$event->entry])) {
            throw $this->failures[$event->entry];
        }
    }

    /**
     * The events told since the last call.
     *
     * @return list<DowntimeEvent>
     */
    public function take(): array
    {
        [$events, $this->events] = [$this->events, []];

        return $events;
    }
}
