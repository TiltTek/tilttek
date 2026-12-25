<?php

declare(strict_types=1);

namespace Tilttek\SessionPrep\Contract;

use Tilttek\SessionPrep\Event\PreparationEvent;

/**
 * Told of each fact once the preparation is kept, by identifiers only. An exception leaves it kept, and the fact is not
 * told again.
 */
interface PreparationObserver
{
    public function notify(PreparationEvent $event): void;
}
