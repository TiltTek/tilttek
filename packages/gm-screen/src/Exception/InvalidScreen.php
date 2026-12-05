<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Exception;

use InvalidArgumentException;

/**
 * A value of a screen, of one of its panels or of a call is out of its shape or its bounds, the placements of the
 * panels name a panel the screen lacks or loop, or a call names a panel the screen does not hold.
 */
final class InvalidScreen extends InvalidArgumentException implements GmScreenException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
