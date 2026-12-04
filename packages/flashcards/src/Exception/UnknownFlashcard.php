<?php

declare(strict_types=1);

namespace Tilttek\Flashcards\Exception;

use OutOfBoundsException;

/**
 * A deck holds no card of the identifier asked.
 */
final class UnknownFlashcard extends OutOfBoundsException implements FlashcardsExceptionInterface
{
    public static function inDeck(string $deck, string $id): self
    {
        return new self(\sprintf('The deck "%s" holds no card "%s".', $deck, $id));
    }
}
