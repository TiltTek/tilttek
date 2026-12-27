<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Throwable;
use Tilttek\GameShelf\Contract\ShelfObserver;
use Tilttek\GameShelf\Event\ShelfEvent;

/**
 * Hands each event of a shelf to the dispatcher of the application, as it is, once the shelf is kept.
 *
 * A listener that fails is logged, and the change is not reported as failed: the shelf is kept already, and the member
 * would make it again. The log names the member by their identifier only, and neither the game nor the copy.
 */
final readonly class DispatchedEvents implements ShelfObserver
{
    public function __construct(
        private EventDispatcherInterface $dispatcher,
        private ?LoggerInterface $logger = null,
    ) {
    }

    #[Override]
    public function notify(ShelfEvent $event): void
    {
        try {
            $this->dispatcher->dispatch($event);
        } catch (Throwable $throwable) {
            $this->logger?->error('A listener of the event {event} of the game shelf of {member} failed.', [
                'event' => $event::class,
                'member' => $event->member,
                'exception' => $throwable,
            ]);
        }
    }
}
