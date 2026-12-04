<?php

declare(strict_types=1);

namespace Tilttek\Flashcards;

use Phil\SpacedRepetition\Rating;

/**
 * How a typed answer compares with the back of a card.
 */
enum Verdict: string
{
    /** The same words, once case, accents, punctuation and spaces are set aside. */
    case Exact = 'exact';

    /** A slip of a letter or two in the words, the numbers all right. */
    case Close = 'close';

    /** Anything else. */
    case Wrong = 'wrong';

    /**
     * The answer a review screen offers first for this verdict — Good, Hard or Again —, which the learner may change.
     */
    public function rating(): Rating
    {
        return match ($this) {
            self::Exact => Rating::Good,
            self::Close => Rating::Hard,
            self::Wrong => Rating::Again,
        };
    }
}
