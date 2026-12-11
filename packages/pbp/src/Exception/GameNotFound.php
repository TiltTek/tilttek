<?php

declare(strict_types=1);

namespace Tilttek\Pbp\Exception;

use DomainException;

/**
 * No game has the identifier.
 */
final class GameNotFound extends DomainException implements PbpExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No game "%s".', $id));
    }
}
