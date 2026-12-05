<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz;

/**
 * The result of a finished attempt, for the participant and the organizers only: the count of right answers is never
 * a score to show to other players.
 */
final readonly class Result
{
    /**
     * @param list<string> $missed          the questions answered wrong, in the order they were asked
     * @param list<string> $missedMandatory the mandatory questions among them
     */
    public function __construct(
        public Outcome $outcome,
        public int $right,
        public int $asked,
        public int $passMark,
        public array $missed,
        public array $missedMandatory,
    ) {
    }

    public function passed(): bool
    {
        return Outcome::Passed === $this->outcome;
    }
}
