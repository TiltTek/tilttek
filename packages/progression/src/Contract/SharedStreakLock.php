<?php

declare(strict_types=1);

namespace Tilttek\Progression\Contract;

use Closure;
use Phil\Resource\ResourceReference;

/**
 * Keeps two invitations of the same member apart: the shared streaks of both members are counted and the invitation
 * written while any other invitation of either waits, so that two requests at the same instant cannot pass the limit
 * of shared streaks together.
 */
interface SharedStreakLock
{
    /**
     * Runs the work while no other work for any of the members runs, and gives back what it returns; the locks are
     * released when the work ends, by a return or by an exception.
     *
     * @template T
     *
     * @param list<ResourceReference> $members
     * @param Closure(): T            $work
     *
     * @return T
     */
    public function hold(array $members, Closure $work): mixed;
}
