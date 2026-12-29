<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Domain\Exception;

use RuntimeException;
use Throwable;
use Tilttek\ReadingQuests\Exception\ReadingQuestsExceptionInterface;

/**
 * Another request stored the same reading first, or the database refused the write for a lock: nothing was stored.
 * The application reads the reading again, and records the position again only when it goes at least as far: the last
 * one recorded is the place to resume, whatever was read meanwhile. The activities already recorded count once.
 */
final class ReadingConflict extends RuntimeException implements ReadingQuestsExceptionInterface
{
    public static function on(string $reader, string $book, int $reading, ?Throwable $previous = null): self
    {
        return new self(\sprintf('The reading %d of the book "%s" by "%s" was stored by another request first.', $reading, $book, $reader), previous: $previous);
    }
}
