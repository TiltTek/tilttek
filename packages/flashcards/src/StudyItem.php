<?php

declare(strict_types=1);

namespace Tilttek\Flashcards;

use Phil\SpacedRepetition\Card;
use Phil\SpacedRepetition\CardState;

/**
 * A card to show in a session and its schedule, under the same identifier.
 */
final readonly class StudyItem
{
    public function __construct(
        public Flashcard $flashcard,
        public Card $schedule,
    ) {
    }

    /** Whether the learner sees the card for the first time. */
    public function isNew(): bool
    {
        return CardState::New === $this->schedule->state;
    }
}
