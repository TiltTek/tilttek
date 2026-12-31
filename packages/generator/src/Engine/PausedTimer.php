<?php

declare(strict_types=1);

namespace Tilttek\Generator\Engine;

use Closure;
use Override;
use Tilttek\Generator\Timer;

/**
 * A clock that stands still while the engine reads or compiles a part of the catalog, which no limit of a draw counts.
 *
 * @internal
 */
final class PausedTimer implements Timer
{
    private float $paused = 0.0;

    public function __construct(private readonly Timer $timer)
    {
    }

    #[Override]
    public function now(): float
    {
        return $this->timer->now() - $this->paused;
    }

    /**
     * @template T
     *
     * @param-immediately-invoked-callable $work
     *
     * @param Closure(): T $work
     *
     * @return T
     */
    public function pause(Closure $work): mixed
    {
        $started = $this->timer->now();

        try {
            return $work();
        } finally {
            $this->paused += $this->timer->now() - $started;
        }
    }
}
