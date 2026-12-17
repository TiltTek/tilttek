<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * One section printed on a sheet, with the lines it shows.
 */
final readonly class SheetSection
{
    /**
     * @param list<Line> $lines
     */
    public function __construct(
        public Section $section,
        public array $lines,
    ) {
    }
}
