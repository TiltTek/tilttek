<?php

declare(strict_types=1);

namespace Tilttek\Predictions;

/**
 * How many members gave each answer to a question, once its deadline has passed. A question by choice counts each
 * outcome, picked or not, in its order; one by probability counts for each outcome the members who find it the most
 * likely, a tie counting for each of its outcomes; one on a number counts each number given, the lowest first.
 */
final readonly class Distribution
{
    /**
     * @param array<int|string, int> $counts by outcome or by number
     * @param int                    $total  how many members made a prediction
     */
    public function __construct(
        public Question $question,
        public array $counts,
        public int $total,
    ) {
    }

    /**
     * How many members gave this outcome or this number; 0 when none did.
     */
    public function of(string|int $answer): int
    {
        return $this->counts[$answer] ?? 0;
    }
}
