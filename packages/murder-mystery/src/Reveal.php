<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery;

use Tilttek\PuzzleBuilder\GuessOutcome;

/**
 * The end of the evening: the solution, and what each guest's accusation gave against it.
 */
final readonly class Reveal
{
    /**
     * @param array<string, GuessOutcome> $outcomes by guest, for each guest who accused
     */
    public function __construct(
        public Accusation $solution,
        public array $outcomes,
    ) {
    }

    /**
     * The guests who named the culprit and every part the solution asks, in the order they first accused.
     *
     * @return list<string>
     */
    public function rightGuests(): array
    {
        return array_keys(array_filter($this->outcomes, static fn (GuessOutcome $outcome): bool => GuessOutcome::Correct === $outcome));
    }
}
