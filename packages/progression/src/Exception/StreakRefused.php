<?php

declare(strict_types=1);

namespace Tilttek\Progression\Exception;

use DomainException;

/**
 * A request about a streak the library turns down: a pause past the streak's yearly allowance or in the past, an
 * invitation past the limit of shared streaks, an answer from a member the shared streak does not concern.
 */
final class StreakRefused extends DomainException implements ProgressionException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
