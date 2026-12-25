<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Exception;

use DomainException;

/**
 * No outing has the identifier.
 */
final class OutingNotFound extends DomainException implements WestMarchesExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No outing "%s".', $id));
    }
}
