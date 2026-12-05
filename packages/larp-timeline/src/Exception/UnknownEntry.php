<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline\Exception;

use OutOfBoundsException;

/**
 * An entry asked of a timeline by an identifier it does not hold.
 */
final class UnknownEntry extends OutOfBoundsException implements LarpTimelineExceptionInterface
{
    public static function named(string $id): self
    {
        return new self(\sprintf('The timeline holds no entry "%s".', $id));
    }
}
