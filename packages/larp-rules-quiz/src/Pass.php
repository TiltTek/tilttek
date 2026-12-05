<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz;

use DateTimeImmutable;

/**
 * The latest pass of a participant: the version of the rules it was for, the attempt and when it finished.
 */
final readonly class Pass
{
    public function __construct(
        public string $rulesVersion,
        public int $attempt,
        public DateTimeImmutable $at,
    ) {
    }
}
