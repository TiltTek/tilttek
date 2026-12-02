<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests\Exception;

use OutOfBoundsException;

/**
 * The shelf holds no book of this identifier.
 */
final class UnknownBook extends OutOfBoundsException implements ReadingQuestsExceptionInterface
{
    public static function named(string $id): self
    {
        return new self(\sprintf('The shelf holds no book "%s".', $id));
    }
}
