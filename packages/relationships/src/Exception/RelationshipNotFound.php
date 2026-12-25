<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Exception;

use DomainException;

/**
 * No relationship has the identifier.
 */
final class RelationshipNotFound extends DomainException implements RelationshipsExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No relationship "%s".', $id));
    }
}
