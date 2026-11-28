<?php

declare(strict_types=1);

namespace Tilttek\Kudos\Contract;

use Closure;
use Phil\Resource\ResourceReference;

/**
 * Keeps two gifts of the same giver apart: the caps of one are checked and its thanks written while the other waits,
 * so that two requests at the same instant cannot both pass the daily cap or the limit per receiver.
 */
interface GiverLock
{
    /**
     * Runs the work while no other work for the same giver runs, and gives back what it returns; the lock is released
     * when the work ends, by a return or by an exception.
     *
     * @template T
     *
     * @param Closure(): T $work
     *
     * @return T
     */
    public function hold(ResourceReference $giver, Closure $work): mixed;
}
