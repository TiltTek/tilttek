<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Exception;

use DomainException;

/**
 * No character has the identifier.
 */
final class CharacterNotFound extends DomainException implements WestMarchesExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No character "%s".', $id));
    }
}
