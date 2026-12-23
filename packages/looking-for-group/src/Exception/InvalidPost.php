<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Exception;

use InvalidArgumentException;

/**
 * A post or a search the library refuses: seats out of bounds, a slot that ends before it starts, a system key or a
 * language that is not one, too many values, a minimum overlap out of a week.
 */
final class InvalidPost extends InvalidArgumentException implements LookingForGroupExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
