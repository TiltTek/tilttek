<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Application;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Throwable;
use Tilttek\PlayLog\Contract\PlayObserver;
use Tilttek\PlayLog\Event\PlayEvent;

/**
 * Hands each event of the log to the dispatcher of the application, as it is, once the play is kept.
 *
 * One change may raise several events, one for each seat. A listener that fails is logged, and the next events still go:
 * the play is kept already, and nothing would tell the other members later.
 */
final readonly class DispatchedEvents implements PlayObserver
{
    public function __construct(
        private EventDispatcherInterface $dispatcher,
        private ?LoggerInterface $logger = null,
    ) {
    }

    #[Override]
    public function notify(PlayEvent $event): void
    {
        try {
            $this->dispatcher->dispatch($event);
        } catch (Throwable $throwable) {
            $this->logger?->error('A listener of the event {event} of the play {play} failed.', [
                'event' => $event::class,
                'play' => $event->play,
                'exception' => $throwable,
            ]);
        }
    }
}
