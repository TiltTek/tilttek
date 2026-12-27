<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery;

use Tilttek\MurderMystery\Exception\InvalidMystery;
use Tilttek\MurderMystery\Internal\Guard;

/**
 * What the host keeps at hand during the evening: an opening to read aloud, then for each round what happens in it and
 * when to move on. It holds neither the solution, nor the booklets, nor the clues, so that it can be printed or
 * exported and left on the table; the library does not read its texts, whose author keeps the culprit out of them.
 */
final readonly class HostGuide
{
    public const int MAX_OPENING_BYTES = 5_000;

    public const int MAX_ROUND_BYTES = 5_000;

    /**
     * @param string       $opening read aloud to every guest as the evening begins; empty for none
     * @param list<string> $rounds  what the host needs to run each round, from the first; an empty text when a round
     *                              needs none
     *
     * @throws InvalidMystery when a text is out of its shape, or there are more rounds than a mystery may have
     */
    public function __construct(
        public string $opening = '',
        public array $rounds = [],
    ) {
        if ('' !== $opening) {
            Guard::text($opening, self::MAX_OPENING_BYTES, 'The opening of a host guide', lines: true);
        }

        Guard::range(\count($rounds), 0, Mystery::MAX_ROUNDS, 'The rounds of a host guide');

        foreach ($rounds as $round) {
            if ('' !== $round) {
                Guard::text($round, self::MAX_ROUND_BYTES, 'A round of a host guide', lines: true);
            }
        }
    }

    /** What the host needs to run the round, counted from 1; empty when the guide says nothing of it. */
    public function round(int $round): string
    {
        return $this->rounds[$round - 1] ?? '';
    }
}
