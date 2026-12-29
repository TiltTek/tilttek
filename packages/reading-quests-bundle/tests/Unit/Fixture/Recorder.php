<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use ReflectionClass;
use RuntimeException;

/**
 * An event dispatcher that keeps what it is given, except the events its listener fails on.
 */
final class Recorder implements EventDispatcherInterface
{
    /**
     * @var list<object>
     */
    public array $events = [];

    /**
     * @var list<class-string> the events whose listener fails
     */
    public array $failing = [];

    #[Override]
    public function dispatch(object $event): object
    {
        if (\in_array($event::class, $this->failing, true)) {
            throw new RuntimeException(\sprintf('The listener of %s failed.', new ReflectionClass($event)->getShortName()));
        }

        $this->events[] = $event;

        return $event;
    }
}
