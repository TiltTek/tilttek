<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Infrastructure\View;

/**
 * A field on the page: its label, in the language of the page, and its value, in that of its table.
 */
final readonly class FieldView
{
    /**
     * @param int|string|array<mixed>|null $value
     * @param ?string                      $lang  the language of the table when it is not that of the page
     */
    public function __construct(
        public string $label,
        public int|string|array|null $value,
        public ?string $lang = null,
    ) {
    }
}
