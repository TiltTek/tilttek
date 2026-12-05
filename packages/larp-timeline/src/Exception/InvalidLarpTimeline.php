<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline\Exception;

use InvalidArgumentException;
use Throwable;

/**
 * A value the library refuses: a world date, a bound, an entry, an audience, a reveal time, a timeline or a stored
 * form out of its shape or its bounds, or a date the calendar of the world does not hold.
 */
final class InvalidLarpTimeline extends InvalidArgumentException implements LarpTimelineExceptionInterface
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, previous: $previous);
    }

    /**
     * A refusal of a stored form, with the place of the value refused.
     */
    public static function at(string $place, string $reason, ?Throwable $previous = null): self
    {
        return new self(\sprintf('%s: %s', $place, $reason), previous: $previous);
    }
}
