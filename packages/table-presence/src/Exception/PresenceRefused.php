<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Exception;

use DomainException;

/**
 * The change is well formed but not allowed on a table in its state: the table is closed, a member is admitted twice,
 * the last member is removed, an identifier is taken.
 */
final class PresenceRefused extends DomainException implements PresenceException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
