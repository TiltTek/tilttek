<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery;

/**
 * What the player of a character reads: its name, its introduction, and the parts of its booklet opened so far, or all
 * of them for the host who prints the booklets before the evening.
 */
final readonly class Booklet
{
    /**
     * @param list<string> $parts the parts opened, from the first round; an empty part when a round brought nothing new
     */
    public function __construct(
        public string $character,
        public string $name,
        public string $introduction,
        public array $parts,
    ) {
    }

    public static function of(Character $character, int $rounds): self
    {
        return new self($character->id, $character->name, $character->introduction, \array_slice($character->booklet, 0, $rounds));
    }
}
