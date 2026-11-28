<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Exception;

use InvalidArgumentException;

/**
 * A value of a table, a member, a policy or a call is out of its shape or its bounds.
 */
final class InvalidPresence extends InvalidArgumentException implements PresenceException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
