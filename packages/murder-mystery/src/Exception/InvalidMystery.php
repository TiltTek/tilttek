<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: an identifier out of its shape, a text too long or blank, a count out of its range, a
 * script whose parts do not fit together, an accusation naming what the script does not hold.
 */
final class InvalidMystery extends InvalidArgumentException implements MysteryExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
