<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz;

use DateTimeImmutable;

/**
 * Whether a participant passed the rules quiz on its current version of the rules: what a check-in desk reads before
 * letting a player into the game. It tells passed or to take, never a count of right answers.
 */
final readonly class Clearance
{
    public function __construct(
        public string $quiz,
        public string $participant,
        public string $rulesVersion,
        public ?DateTimeImmutable $passedAt = null,
    ) {
    }

    public function isCleared(): bool
    {
        return $this->passedAt instanceof DateTimeImmutable;
    }
}
