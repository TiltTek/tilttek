<?php

declare(strict_types=1);

namespace Tilttek\GameNight\Contract;

use Tilttek\GameNight\Event\NightEvent;

/**
 * Told of the facts of a night once they are kept, each once: the library never repeats one, even when the observer
 * fails on it, and sends no reminder. An exception leaves the change kept; the other facts are told, then the first
 * exception is thrown.
 */
interface NightObserver
{
    public function notify(NightEvent $event): void;
}
