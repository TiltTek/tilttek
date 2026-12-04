<?php

declare(strict_types=1);

namespace Tilttek\Flashcards\Exception;

use InvalidArgumentException;

/**
 * A study session or an answer asked with schedules or limits the library does not accept.
 */
final class StudyRefused extends InvalidArgumentException implements FlashcardsExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
