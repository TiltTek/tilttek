<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Progression;

/**
 * What writing an award did, participant by participant: each is in one of the lists.
 */
final readonly class ExperienceReport
{
    /**
     * @param list<string> $recorded    those whose experience was written now
     * @param list<string> $already     those whose experience was there, from an earlier run
     * @param list<string> $cancelled   those whose experience was taken back; writing the award again does not give it back
     * @param list<string> $conflicting those who already have, for this game, other points or another character
     * @param list<string> $unmatched   those the application gave no subject for
     */
    public function __construct(
        public array $recorded,
        public array $already,
        public array $cancelled,
        public array $conflicting,
        public array $unmatched,
    ) {
    }

    /**
     * Whether nobody is left for the team to settle.
     */
    public function isSettled(): bool
    {
        return [] === $this->conflicting && [] === $this->unmatched;
    }
}
