<?php

declare(strict_types=1);

namespace Tilttek\Progression\Build;

use DateTimeImmutable;

/**
 * A build a player or a game master tries without touching the character: one of several alternatives over the same
 * experience, at its version — each save of the same name is the next — or a trial character, which spends a budget of
 * its own from nothing and is never applied.
 */
final readonly class Draft
{
    public function __construct(
        public string $name,
        public string $label,
        public int $version,
        public Build $build,
        public DateTimeImmutable $savedAt,
        public ?int $trialBudget = null,
    ) {
    }

    public function isTrial(): bool
    {
        return null !== $this->trialBudget;
    }
}
