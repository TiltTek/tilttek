<?php

declare(strict_types=1);

namespace Tilttek\Generator\Engine;

/**
 * The processor time in what `getrusage()` gives: the work of the program and that of the system for it.
 *
 * @internal
 */
final readonly class ProcessorTime
{
    /**
     * @param array<string, int> $usage
     */
    public static function milliseconds(array $usage): float
    {
        return ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec']) * 1000 + ($usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec']) / 1000;
    }
}
