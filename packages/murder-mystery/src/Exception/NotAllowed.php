<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery\Exception;

use DomainException;

/**
 * A member who may not do this: only the host runs the party and reads the whole script, and only a guest accuses.
 */
final class NotAllowed extends DomainException implements MysteryExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
