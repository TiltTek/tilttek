<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Tests\Unit\Fixture;

use Override;
use Tilttek\HomebrewHub\Contract\HomebrewObserver;
use Tilttek\HomebrewHub\Event\HomebrewEvent;

/**
 * Records what the services tell, in order.
 */
final class Observed implements HomebrewObserver
{
    /** @var list<HomebrewEvent> */
    public array $events = [];

    #[Override]
    public function notify(HomebrewEvent $event): void
    {
        $this->events[] = $event;
    }

    /**
     * The events told since the last call.
     *
     * @return list<HomebrewEvent>
     */
    public function take(): array
    {
        [$events, $this->events] = [$this->events, []];

        return $events;
    }
}
