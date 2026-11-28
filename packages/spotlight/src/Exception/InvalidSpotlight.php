<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Exception;

use InvalidArgumentException;

/**
 * A value of a table, a fairness policy or a call is out of its shape or its bounds.
 */
final class InvalidSpotlight extends InvalidArgumentException implements SpotlightException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
