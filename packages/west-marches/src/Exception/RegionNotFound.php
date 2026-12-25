<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Exception;

use DomainException;

/**
 * No region has the identifier.
 */
final class RegionNotFound extends DomainException implements WestMarchesExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No region "%s".', $id));
    }
}
