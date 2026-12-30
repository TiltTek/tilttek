<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Infrastructure\View;

/**
 * An attribute on the page: its full name, its abbreviation when the system has one, and its value.
 */
final readonly class AttributeView
{
    public function __construct(
        public Wording $name,
        public ?Wording $abbreviation,
        public int $value,
    ) {
    }
}
