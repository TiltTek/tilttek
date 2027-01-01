<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\Console;

/**
 * What a command says of a projection it ran.
 *
 * @internal
 */
final class AppliedEntries
{
    private function __construct()
    {
    }

    public static function line(string $projection, int $count): string
    {
        return \sprintf(1 === $count ? '%s: %d entry applied.' : '%s: %d entries applied.', $projection, $count);
    }
}
