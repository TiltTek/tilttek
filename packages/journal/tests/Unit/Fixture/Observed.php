<?php

declare(strict_types=1);

namespace Tilttek\Journal\Tests\Unit\Fixture;

use Override;
use Tilttek\Journal\Contract\JournalObserverInterface;
use Tilttek\Journal\Event\JournalEventInterface;

/**
 * An observer that keeps the events it is told, in order.
 */
final class Observed implements JournalObserverInterface
{
    /** @var list<JournalEventInterface> */
    public array $events = [];

    #[Override]
    public function notify(JournalEventInterface $event): void
    {
        $this->events[] = $event;
    }

    public function clear(): void
    {
        $this->events = [];
    }
}
