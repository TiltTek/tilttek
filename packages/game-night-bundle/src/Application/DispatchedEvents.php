<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Throwable;
use Tilttek\GameNight\Contract\NightObserver;
use Tilttek\GameNight\Event\NightEvent;

/**
 * Hands each event of a night to the dispatcher of the application, as it is, once the night is kept.
 *
 * One change may raise several events, an offered place each. A listener that fails is logged, and the next events still
 * go: the night is kept already, and nothing would tell the other members later.
 */
final readonly class DispatchedEvents implements NightObserver
{
    public function __construct(
        private EventDispatcherInterface $dispatcher,
        private ?LoggerInterface $logger = null,
    ) {
    }

    #[Override]
    public function notify(NightEvent $event): void
    {
        try {
            $this->dispatcher->dispatch($event);
        } catch (Throwable $throwable) {
            $this->logger?->error('A listener of the event {event} of the game night {night} failed.', [
                'event' => $event::class,
                'night' => $event->night,
                'exception' => $throwable,
            ]);
        }
    }
}
