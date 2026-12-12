<?php

declare(strict_types=1);

namespace Tilttek\Badges\Exception;

use OutOfBoundsException;

final class UnknownClaim extends OutOfBoundsException implements BadgesException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('There is no claim "%s".', $id));
    }
}
