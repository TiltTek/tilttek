<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

/**
 * One vote of the public: the badge it was cast with, and the entry it chose.
 */
final readonly class Vote
{
    public function __construct(
        public string $badge,
        public string $entry,
    ) {
    }
}
