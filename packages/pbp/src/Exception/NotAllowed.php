<?php

declare(strict_types=1);

namespace Tilttek\Pbp\Exception;

use DomainException;

/**
 * A member who may not do this: not the game master, not invited to the scene, not the author of the post.
 */
final class NotAllowed extends DomainException implements PbpExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
