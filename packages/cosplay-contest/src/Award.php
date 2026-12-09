<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

/**
 * One award: what it is for, the division of a division award, the entries that share it — several when they are
 * tied —, and the score that won it: the jury's, from 0 to 1, or the number of votes of the public.
 */
final readonly class Award
{
    /**
     * @param non-empty-list<string> $entries
     */
    public function __construct(
        public AwardKind $kind,
        public ?string $division,
        public array $entries,
        public float|int $score,
    ) {
    }
}
