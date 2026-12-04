<?php

declare(strict_types=1);

namespace Tilttek\Flashcards\Exception;

use InvalidArgumentException;
use Throwable;

/**
 * A card, a deck or a source of cards is out of its shape or its bounds.
 */
final class InvalidFlashcard extends InvalidArgumentException implements FlashcardsExceptionInterface
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, previous: $previous);
    }
}
