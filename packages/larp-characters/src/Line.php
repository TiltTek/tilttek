<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * One field printed on a sheet, with its value, or null for a blank line left to fill by hand.
 */
final readonly class Line
{
    /**
     * @param string|int|bool|list<string>|null $value
     */
    public function __construct(
        public Field $field,
        public string|int|bool|array|null $value,
    ) {
    }

    public function isBlank(): bool
    {
        return null === $this->value;
    }
}
