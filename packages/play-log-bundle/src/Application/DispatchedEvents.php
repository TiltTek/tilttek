<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Application;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\PlayLog\Contract\PlayObserver;
use Tilttek\PlayLog\Event\PlayEvent;

/**
 * Hands each event of the log to the dispatcher of the application, as it is, once the play is kept.
 */
final readonly class DispatchedEvents implements PlayObserver
{
    public function __construct(
        private EventDispatcherInterface $dispatcher,
    ) {
    }

    #[Override]
    public function notify(PlayEvent $event): void
    {
        $this->dispatcher->dispatch($event);
    }
}
