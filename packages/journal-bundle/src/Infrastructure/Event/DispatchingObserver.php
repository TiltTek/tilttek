<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Infrastructure\Event;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\Journal\Contract\JournalObserverInterface;
use Tilttek\Journal\Event\JournalEventInterface;

/**
 * Hands each event of the journal to the application's event dispatcher, as it is: a listener names the event's class.
 * Without a dispatcher, the events go nowhere.
 */
final readonly class DispatchingObserver implements JournalObserverInterface
{
    public function __construct(
        private ?EventDispatcherInterface $dispatcher = null,
    ) {
    }

    #[Override]
    public function notify(JournalEventInterface $event): void
    {
        $this->dispatcher?->dispatch($event);
    }
}
