<?php

declare(strict_types=1);

namespace Tilttek\Pbp\Exception;

use DomainException;

/**
 * The scene has no post at this place.
 */
final class PostNotFound extends DomainException implements PbpExceptionInterface
{
    public static function at(string $scene, int $sequence): self
    {
        return new self(\sprintf('No post %d in the scene "%s".', $sequence, $scene));
    }
}
