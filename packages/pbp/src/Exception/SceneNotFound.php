<?php

declare(strict_types=1);

namespace Tilttek\Pbp\Exception;

use DomainException;

/**
 * No scene has the identifier.
 */
final class SceneNotFound extends DomainException implements PbpExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No scene "%s".', $id));
    }
}
