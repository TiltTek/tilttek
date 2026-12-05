<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Contract;

use Tilttek\GmScreen\Event\ScreenEvent;

/**
 * Told of each fact once the screen is kept, by identifiers only.
 */
interface ScreenObserver
{
    public function notify(ScreenEvent $event): void;
}
