<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * The sheets of a batch that share an option of the field it is grouped by, as one envelope per faction; the option
 * is null for the characters without value.
 */
final readonly class Group
{
    /**
     * @param list<Sheet> $sheets
     */
    public function __construct(
        public ?string $option,
        public array $sheets,
    ) {
    }
}
