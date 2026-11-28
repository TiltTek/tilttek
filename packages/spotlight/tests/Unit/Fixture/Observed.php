<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Tests\Unit\Fixture;

use Override;
use Tilttek\Spotlight\Contract\SpotlightObserver;
use Tilttek\Spotlight\Event\SpotlightEvent;

/**
 * Records what the spotlight tells, in order.
 */
final class Observed implements SpotlightObserver
{
    /** @var list<SpotlightEvent> */
    public array $events = [];

    #[Override]
    public function notify(SpotlightEvent $event): void
    {
        $this->events[] = $event;
    }

    /**
     * The events told since the last call.
     *
     * @return list<SpotlightEvent>
     */
    public function take(): array
    {
        [$events, $this->events] = [$this->events, []];

        return $events;
    }
}
