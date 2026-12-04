<?php

declare(strict_types=1);

namespace Tilttek\Flashcards;

/**
 * Which way a card asks: from the name to what it means, from what it means to the name, or both, each a card of its
 * own with its own schedule.
 */
enum Direction: string
{
    /** The name on the front — `Prone` —, what it means on the back. */
    case Forward = 'forward';

    /** What it means on the front, the name to find on the back. */
    case Reverse = 'reverse';

    /** Two cards: the forward one, then the reverse one. */
    case Both = 'both';

    public function includesForward(): bool
    {
        return self::Reverse !== $this;
    }

    public function includesReverse(): bool
    {
        return self::Forward !== $this;
    }
}
