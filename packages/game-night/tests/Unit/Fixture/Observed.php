<?php

declare(strict_types=1);

namespace Tilttek\GameNight\Tests\Unit\Fixture;

use Override;
use Throwable;
use Tilttek\GameNight\Contract\NightObserver;
use Tilttek\GameNight\Event\NightEvent;

/**
 * An observer that keeps the events it is told, in order, then fails on those it is told to.
 */
final class Observed implements NightObserver
{
    /** @var list<NightEvent> */
    private array $events = [];

    /** @var array<string, Throwable> by event and its place since the last call */
    public array $failures = [];

    #[Override]
    public function notify(NightEvent $event): void
    {
        $this->events[] = $event;

        if (isset($this->failures[$event::class.\count($this->events)])) {
            throw $this->failures[$event::class.\count($this->events)];
        }
    }

    /**
     * The events told since the last call, which are forgotten.
     *
     * @return list<NightEvent>
     */
    public function take(): array
    {
        $events = $this->events;
        $this->events = [];

        return $events;
    }
}
