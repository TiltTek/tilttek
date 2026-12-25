<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture;

use Closure;
use Override;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * A dispatcher that keeps the events it is given, and does with each what the test asks.
 */
final class Listener implements EventDispatcherInterface
{
    /** @var list<object> */
    public array $events = [];

    /** @var ?Closure(object): void */
    public ?Closure $does = null;

    #[Override]
    public function dispatch(object $event): object
    {
        $this->events[] = $event;
        ($this->does ?? static function (): void {})($event);

        return $event;
    }

    /**
     * The short names of the events, then none are left.
     *
     * @return list<string>
     */
    public function told(): array
    {
        $told = array_map(static fn (object $event): string => substr((string) strrchr($event::class, '\\'), 1), $this->events);
        $this->events = [];

        return $told;
    }
}
