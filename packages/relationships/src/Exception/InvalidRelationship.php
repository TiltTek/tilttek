<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: an identifier out of its shape, a text too long or blank, a standing out of its bounds,
 * too many secrets, a change dated before the one it follows, an exploration too deep.
 */
final class InvalidRelationship extends InvalidArgumentException implements RelationshipsExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
