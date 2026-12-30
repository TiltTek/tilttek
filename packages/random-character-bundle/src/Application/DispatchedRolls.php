<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Application;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Throwable;
use Tilttek\RandomCharacter\Contract\CharacterObserver;
use Tilttek\RandomCharacter\Event\CharacterRolled;

/**
 * Hands each roll to the event dispatcher of the application. A listener that fails is logged, and the character is given
 * all the same.
 */
final readonly class DispatchedRolls implements CharacterObserver
{
    public function __construct(
        private EventDispatcherInterface $events,
        private ?LoggerInterface $logger = null,
    ) {
    }

    #[Override]
    public function notify(CharacterRolled $event): void
    {
        try {
            $this->events->dispatch($event);
        } catch (Throwable $throwable) {
            $this->logger?->error('A listener of the roll of a character by the rules {rules} failed.', ['rules' => $event->rules, 'exception' => $throwable]);
        }
    }
}
