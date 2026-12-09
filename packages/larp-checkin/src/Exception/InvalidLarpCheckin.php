<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: a participant, an entry rule, a rulebook, a roster or an award out of its shape or its
 * bounds.
 */
final class InvalidLarpCheckin extends InvalidArgumentException implements LarpCheckinExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }

    /**
     * A refusal of a stored form, with the place of the value refused.
     */
    public static function at(string $place, string $reason): self
    {
        return new self(\sprintf('%s: %s', $place, $reason));
    }
}
