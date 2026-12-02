<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests\Exception;

use InvalidArgumentException;
use Throwable;

/**
 * A book, a measure, a reading, a step or a goal is out of its shape or its bounds.
 */
final class InvalidReadingQuest extends InvalidArgumentException implements ReadingQuestsExceptionInterface
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, previous: $previous);
    }
}
