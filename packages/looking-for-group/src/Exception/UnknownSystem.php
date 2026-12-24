<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Exception;

use DomainException;

/**
 * A post or a search names a game system the application does not know.
 */
final class UnknownSystem extends DomainException implements LookingForGroupExceptionInterface
{
    public static function of(string $key): self
    {
        return new self(\sprintf('The game system "%s" is not one the application knows.', $key));
    }
}
