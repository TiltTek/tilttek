<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: a field, a section, a template, a character, a value, a batch or a stored form out of
 * its shape or its bounds.
 */
final class InvalidLarpCharacters extends InvalidArgumentException implements LarpCharactersExceptionInterface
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
