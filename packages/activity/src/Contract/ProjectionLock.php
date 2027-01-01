<?php

declare(strict_types=1);

namespace Tilttek\Activity\Contract;

use Closure;

/**
 * Keeps two runs of the same projection apart, so that they do not apply the same entries twice. It is held per
 * projection: two projections run at the same moment.
 */
interface ProjectionLock
{
    /**
     * Runs the work while it holds the projection's lock, and releases it even when the work fails.
     *
     * @param bool                          $wait whether to wait for the run that holds the lock, or to give up at once
     * @param Closure(Closure(): void): int $work receives the closure that keeps the lock longer, to call after each
     *                                            batch, and returns how many entries it applied
     *
     * @return ?int what the work returned; null when another run holds the lock, and the work did not run
     */
    public function hold(string $projection, bool $wait, Closure $work): ?int;
}
