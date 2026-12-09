<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: a project, a step, a photo, an expense, a material or a stored form out of its shape or
 * its bounds.
 */
final class InvalidCosplayProgress extends InvalidArgumentException implements CosplayProgressExceptionInterface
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
