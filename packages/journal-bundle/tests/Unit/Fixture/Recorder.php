<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Unit\Fixture;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\Journal\Contract\JournalObserverInterface;
use Tilttek\Journal\Event\JournalEventInterface;

/**
 * An event dispatcher and an observer that keep what they are given.
 */
final class Recorder implements EventDispatcherInterface, JournalObserverInterface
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

    #[Override]
    public function notify(JournalEventInterface $event): void
    {
        $this->events[] = $event;
    }
}
