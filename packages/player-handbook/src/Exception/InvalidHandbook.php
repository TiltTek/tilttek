<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: an identifier out of its shape, a text too long, blank or with a character it refuses,
 * a count out of its range, a section key given twice, an edition dated before the one it follows.
 */
final class InvalidHandbook extends InvalidArgumentException implements PlayerHandbookExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
