<?php

declare(strict_types=1);

namespace Tilttek\WestMarches;

/**
 * How much one game master of the group carries: the outings they have scheduled and those they have run.
 */
final readonly class GameMasterLoad
{
    public function __construct(
        public string $member,
        public bool $active,
        public int $scheduled,
        public int $played,
    ) {
    }
}
