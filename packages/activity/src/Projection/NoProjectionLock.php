<?php

declare(strict_types=1);

namespace Tilttek\Activity\Projection;

use Closure;
use Override;
use Tilttek\Activity\Contract\ProjectionLock;

/**
 * No lock: for an application that runs one catch-up of a projection at a time by itself.
 */
final readonly class NoProjectionLock implements ProjectionLock
{
    #[Override]
    public function hold(string $projection, bool $wait, Closure $work): int
    {
        return $work(static function (): void {});
    }
}
