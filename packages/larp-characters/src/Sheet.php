<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * The sheet of one character as a batch prints it: the sections that show at least one line on its copy, then what the
 * appendices of the batch add to it.
 */
final readonly class Sheet
{
    /**
     * @param list<SheetSection> $sections
     * @param list<Insert>       $inserts
     */
    public function __construct(
        public Character $character,
        public array $sections,
        public array $inserts = [],
    ) {
    }
}
