<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Exception;

use DomainException;

/**
 * An attendance award that would give experience to no one: nobody of the roles named entered the game.
 */
final class AwardRefused extends DomainException implements LarpCheckinExceptionInterface
{
    public static function nobodyAttended(string $event): self
    {
        return new self(\sprintf('Nobody of the roles named entered the game "%s": no award is recorded.', $event));
    }
}
