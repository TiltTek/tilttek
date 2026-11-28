<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Internal;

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
}
