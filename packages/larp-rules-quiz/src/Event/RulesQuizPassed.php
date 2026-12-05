<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Event;

/**
 * A participant passed the rules quiz on a version of the rules. It names identifiers only.
 */
final readonly class RulesQuizPassed
{
    public function __construct(
        public string $quiz,
        public string $participant,
        public string $rulesVersion,
        public int $attempt,
    ) {
    }
}
