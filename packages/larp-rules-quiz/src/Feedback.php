<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz;

/**
 * What the participant sees right after an answer: whether it was right, the explanation of the rule and its section,
 * and the result once the answer finishes the attempt.
 */
final readonly class Feedback
{
    public function __construct(
        public RuleQuestion $question,
        public bool $right,
        public ?string $next = null,
        public ?Result $result = null,
    ) {
    }

    public function explanation(): string
    {
        return $this->question->explanation;
    }

    public function section(): ?string
    {
        return $this->question->section;
    }

    public function isLast(): bool
    {
        return $this->result instanceof Result;
    }
}
