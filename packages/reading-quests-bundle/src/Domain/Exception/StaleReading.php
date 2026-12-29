<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Domain\Exception;

use RuntimeException;
use Tilttek\ReadingQuests\Exception\ReadingQuestsExceptionInterface;

/**
 * The position was made in another reading of the book than the reader's current one: sent late, it would count in the
 * next reading, even finish it. Nothing was stored, and sending it again would change nothing: the application drops it.
 */
final class StaleReading extends RuntimeException implements ReadingQuestsExceptionInterface
{
    public function __construct(
        string $message,
        public readonly int $current,
    ) {
        parent::__construct($message);
    }

    public static function of(string $reader, string $book, int $reading, int $current): self
    {
        return new self(\sprintf('The position is of the reading %d of the book "%s" by "%s", who is at the reading %d.', $reading, $book, $reader, $current), $current);
    }
}
