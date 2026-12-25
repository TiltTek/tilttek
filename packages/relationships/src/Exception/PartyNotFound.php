<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Exception;

use DomainException;

/**
 * No party has the identifier, or the reader may not see the one that has it: the message is the same, so that it
 * tells nothing of a party kept secret.
 */
final class PartyNotFound extends DomainException implements RelationshipsExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No party "%s".', $id));
    }
}
