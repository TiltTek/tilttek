<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Tests\Unit\Fixture;

use Override;
use Tilttek\GmScreen\Contract\ScreenObserver;
use Tilttek\GmScreen\Event\ScreenEvent;

/**
 * Records what the service tells, in order.
 */
final class Observed implements ScreenObserver
{
    /** @var list<ScreenEvent> */
    public array $events = [];

    #[Override]
    public function notify(ScreenEvent $event): void
    {
        $this->events[] = $event;
    }

    /**
     * The events told since the last call.
     *
     * @return list<ScreenEvent>
     */
    public function take(): array
    {
        [$events, $this->events] = [$this->events, []];

        return $events;
    }
}
