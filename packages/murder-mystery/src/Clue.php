<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery;

use Tilttek\MurderMystery\Exception\InvalidMystery;
use Tilttek\MurderMystery\Internal\Guard;

/**
 * A clue of the script: handed out as a round opens, or when the host decides, which is how a clue found at the right
 * moment of the evening comes into play. It goes to every guest, or to the player of one character only.
 */
final readonly class Clue
{
    public const int MAX_TEXT_BYTES = 2_000;

    /**
     * @param int|null    $round     the round that hands it out as it opens; null when the host hands it out
     * @param string|null $character the character whose player alone receives it; null for every guest
     *
     * @throws InvalidMystery when a value is out of its shape
     */
    public function __construct(
        public string $id,
        public string $text,
        public ?int $round = null,
        public ?string $character = null,
    ) {
        Guard::identifier($id, 'a clue');
        Guard::text($text, self::MAX_TEXT_BYTES, 'The text of a clue', lines: true);

        if (null !== $round) {
            Guard::range($round, 1, Mystery::MAX_ROUNDS, 'The round of a clue');
        }

        if (null !== $character) {
            Guard::identifier($character, 'a character');
        }
    }

    public function isHandedOutByHost(): bool
    {
        return null === $this->round;
    }

    /** Whether the player of the character receives it. */
    public function isFor(string $character): bool
    {
        return null === $this->character || $character === $this->character;
    }
}
