<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application;

use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Hands the events to the dispatcher of the application, once the change they tell is kept.
 *
 * A listener that fails is logged, and the change is not reported as failed: it is kept already, the member would make it
 * again, and an erasure would stop halfway.
 */
final readonly class Announcements
{
    public function __construct(
        private EventDispatcherInterface $dispatcher,
        private ?LoggerInterface $logger = null,
    ) {
    }

    public function tell(object $event): void
    {
        try {
            $this->dispatcher->dispatch($event);
        } catch (Throwable $throwable) {
            $this->logger?->error('A listener of the event {event} of the costume contests failed.', ['event' => $event::class, 'exception' => $throwable]);
        }
    }
}
