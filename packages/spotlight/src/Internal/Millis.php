<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Internal;

use DateTimeInterface;

/**
 * Instants as milliseconds since the epoch: the library counts and compares them as integers, never as dates.
 *
 * @internal
 */
final class Millis
{
    private function __construct()
    {
    }

    public static function of(DateTimeInterface $moment): int
    {
        return (int) $moment->format('Uv');
    }

    /**
     * The milliseconds from one instant to a later one; zero when the clock went back.
     */
    public static function between(DateTimeInterface $from, int $to): int
    {
        return max(0, $to - self::of($from));
    }
}
