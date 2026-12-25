<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: an identifier out of its shape, a text too long or blank, a number out of its range, a
 * party larger than its outing, a campaign past its limits.
 */
final class InvalidWestMarches extends InvalidArgumentException implements WestMarchesExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
