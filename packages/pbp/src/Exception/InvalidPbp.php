<?php

declare(strict_types=1);

namespace Tilttek\Pbp\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: an identifier out of its shape, a text too long or blank, a number out of its range, a
 * post that does not hold together, a dice expression that does not parse, a game or a scene past its limits.
 */
final class InvalidPbp extends InvalidArgumentException implements PbpExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
