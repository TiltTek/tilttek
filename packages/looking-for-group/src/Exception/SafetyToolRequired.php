<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Exception;

use DomainException;

/**
 * The site requires every table to name a safety tool, and this one names none.
 */
final class SafetyToolRequired extends DomainException implements LookingForGroupExceptionInterface
{
    public static function onTables(): self
    {
        return new self('This site asks every table to name at least one safety tool.');
    }
}
