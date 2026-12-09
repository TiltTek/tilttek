<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest\Exception;

use OutOfBoundsException;

/**
 * An entry or a division asked by an identifier the contest does not hold.
 */
final class UnknownEntry extends OutOfBoundsException implements CosplayContestExceptionInterface
{
    public static function named(string $contest, string $id): self
    {
        return new self(\sprintf('Contest "%s" holds no entry "%s".', $contest, $id));
    }

    public static function division(string $contest, string $id): self
    {
        return new self(\sprintf('Contest "%s" holds no division "%s".', $contest, $id));
    }
}
