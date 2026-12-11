<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery\Exception;

use DomainException;

/**
 * No mystery has the identifier.
 */
final class MysteryNotFound extends DomainException implements MysteryExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No mystery "%s".', $id));
    }
}
