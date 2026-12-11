<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery\Exception;

use DomainException;

/**
 * No party has the identifier, or none the member takes part in.
 */
final class PartyNotFound extends DomainException implements MysteryExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No party "%s".', $id));
    }
}
