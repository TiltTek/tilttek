<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Exception;

use DomainException;

/**
 * The change is well formed but not allowed on a table in its state: the table is closed, a player joins twice, the last
 * player leaves, an identifier is taken.
 */
final class SpotlightRefused extends DomainException implements SpotlightException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
