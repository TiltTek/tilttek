<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * A character moved to another version of its template: the character with the values the template holds, and the
 * values set aside, in the order they were read, for the organisers to copy elsewhere or let go.
 */
final readonly class Rebase
{
    /**
     * @param list<SetAside> $setAside
     */
    public function __construct(
        public Character $character,
        public array $setAside,
    ) {
    }

    /**
     * Every value kept: nothing was set aside.
     */
    public function isLossless(): bool
    {
        return [] === $this->setAside;
    }
}
