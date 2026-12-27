<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application;

use DateTimeImmutable;

/**
 * What a judge gave an entry.
 */
final readonly class ScoreSheet
{
    /**
     * @param array<string, int> $scores by criterion
     */
    public function __construct(
        public array $scores,
        public DateTimeImmutable $givenAt,
    ) {
    }
}
