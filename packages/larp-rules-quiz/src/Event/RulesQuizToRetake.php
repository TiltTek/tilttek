<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Event;

/**
 * A participant finished an attempt without passing: they take the quiz again. It names identifiers only, never the
 * count of right answers.
 */
final readonly class RulesQuizToRetake
{
    public function __construct(
        public string $quiz,
        public string $participant,
        public string $rulesVersion,
        public int $attempt,
    ) {
    }
}
