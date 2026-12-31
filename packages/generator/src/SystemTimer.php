<?php

declare(strict_types=1);

namespace Tilttek\Generator;

use Override;
use Tilttek\Generator\Engine\ProcessorTime;

/**
 * The processor time the process has used: a draw that waits for its turn on a busy machine spends none of its limit.
 *
 * PHP reads it for the process, not for a thread: where threads share the process — FrankenPHP, a thread-safe PHP —, the
 * work of the others would count, and the system's monotonic clock is read instead, as where `getrusage()` is disabled.
 */
final readonly class SystemTimer implements Timer
{
    private bool $processor;

    /**
     * @param bool $threads whether other threads may work in the process: those of a thread-safe PHP, by default
     */
    public function __construct(bool $threads = (bool) \PHP_ZTS)
    {
        $this->processor = !$threads && \function_exists('getrusage');
    }

    #[Override]
    public function now(): float
    {
        /** @var array<string, int>|false $usage */
        $usage = $this->processor ? getrusage() : false;

        if (false === $usage) {
            return hrtime(true) / 1_000_000;
        }

        return ProcessorTime::milliseconds($usage);
    }
}
