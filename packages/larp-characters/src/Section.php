<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;

/**
 * A titled part of a sheet and its fields, in the order they are printed.
 */
final readonly class Section
{
    /**
     * @param list<Field> $fields
     */
    private function __construct(
        public string $key,
        public string $title,
        public array $fields,
    ) {
    }

    /**
     * @throws InvalidLarpCharacters when the key or the title is out of its shape, or the section holds no field
     */
    public static function of(string $key, string $title, Field ...$fields): self
    {
        Text::identifier($key, 'A section key');
        Text::line($title, \sprintf('The title of section "%s"', $key));

        if ([] === $fields) {
            throw InvalidLarpCharacters::because(\sprintf('Section "%s" holds at least one field.', $key));
        }

        return new self($key, $title, array_values($fields));
    }
}
