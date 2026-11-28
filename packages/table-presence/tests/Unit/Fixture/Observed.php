<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Tests\Unit\Fixture;

use Override;
use Tilttek\TablePresence\Contract\PresenceObserver;
use Tilttek\TablePresence\Event\PresenceEvent;

/**
 * Records what the service tells, in order.
 */
final class Observed implements PresenceObserver
{
    /** @var list<PresenceEvent> */
    public array $events = [];

    #[Override]
    public function notify(PresenceEvent $event): void
    {
        $this->events[] = $event;
    }

    /**
     * The events told since the last call.
     *
     * @return list<PresenceEvent>
     */
    public function take(): array
    {
        [$events, $this->events] = [$this->events, []];

        return $events;
    }
}
