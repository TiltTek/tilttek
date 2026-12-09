<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest\Exception;

use InvalidArgumentException;
use Throwable;

/**
 * A value the library refuses: a contest, a division, an entry, a running order, a vote or a stored form out of its
 * shape or its bounds.
 */
final class InvalidCosplayContest extends InvalidArgumentException implements CosplayContestExceptionInterface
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

    /**
     * A refusal of phil/proposal-review or phil/poll under the library's own exception, its message kept.
     */
    public static function from(Throwable $refusal): self
    {
        return new self($refusal->getMessage(), 0, $refusal);
    }
}
