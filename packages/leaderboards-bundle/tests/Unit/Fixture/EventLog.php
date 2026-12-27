<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Tests\Unit\Fixture;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * A dispatcher that keeps the events it is given, and tells them to no one.
 */
final class EventLog implements EventDispatcherInterface
{
    /**
     * @var list<object>
     */
    public array $events = [];

    #[Override]
    public function dispatch(object $event): object
    {
        $this->events[] = $event;

        return $event;
    }

    /**
     * How many events of a class were dispatched.
     *
     * @param class-string $class
     */
    public function count(string $class): int
    {
        return \count(array_filter($this->events, static fn (object $event): bool => $event instanceof $class));
    }
}
